<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\TopupOrder;
use App\Models\PaymentTransaction;
use App\Models\PayoutTransaction;
use App\Models\Setting;
use App\Models\AuditLog;
use App\Services\XenithPayService;

class FinanceController extends Controller
{
    protected XenithPayService $xenithService;

    public function __construct(XenithPayService $xenithService)
    {
        $this->xenithService = $xenithService;
    }

    /**
     * Helper: Ensure current user is SUPERADMIN or ADMIN (case-insensitive)
     */
    private function isFinanceAuthorized(): bool
    {
        $role = strtoupper(trim((string)(Auth::user()->role ?? '')));
        return in_array($role, ['SUPERADMIN', 'ADMIN'], true);
    }

    /**
     * Display Admin & Super Admin Finance Dashboard
     */
    public function index(Request $request)
    {
        if (!$this->isFinanceAuthorized()) {
            abort(403, 'Akses Terbatas: Hanya Pengurus Admin & Super Admin IPPTI yang dapat mengakses Menu Keuangan.');
        }

        PayoutTransaction::ensureTableExists();

        // 1. Live Xenith Balances (safe call to production API)
        $balanceData = [
            'available_balance' => 0,
            'pending_balance' => 0,
            'total_balance' => 0,
            'currency' => 'IDR',
            'success' => false,
        ];
        
        try {
            $balanceData = $this->xenithService->getBalances();
        } catch (\Throwable $e) {
            // fallback gracefully
        }

        // 2. Auto-sync remote payins from Xenith Production API if requested or on load
        try {
            $remotePayins = $this->xenithService->getPayInsList(1, 50);
            if (!empty($remotePayins['data']) && is_array($remotePayins['data'])) {
                foreach ($remotePayins['data'] as $payin) {
                    $ref = $payin['referenceCode'] ?? $payin['reference_id'] ?? $payin['id'] ?? null;
                    if (!$ref) continue;

                    $rawStatus = strtoupper((string)($payin['status'] ?? 'PENDING'));
                    $isSuccess = in_array($rawStatus, ['COMPLETED', 'SUCCESS', 'PAID', 'SETTLED']);
                    $trxStatus = $isSuccess ? 'paid' : (in_array($rawStatus, ['PENDING', 'PROCESSING']) ? 'pending' : 'failed');
                    $topupStatus = $isSuccess ? 'success' : (in_array($rawStatus, ['PENDING', 'PROCESSING']) ? 'pending' : 'failed');
                    $amt = (float)($payin['amount'] ?? $payin['initiatedAmount'] ?? $payin['totalAmount'] ?? 0);
                    $isMembershipRef = str_starts_with((string)$ref, 'MEMBER-REG-') || str_starts_with((string)$ref, 'MEMBER-REN-');
                    $issuedPoints = $isMembershipRef ? 0 : (int)$amt;
                    $channel = $payin['paymentChannel'] ?? $payin['paymentMethod'] ?? 'Xenith Pay';
                    $createdAt = isset($payin['createdAt']) ? \Carbon\Carbon::parse($payin['createdAt']) : now();

                    // Sync into PaymentTransaction (primary ledger)
                    $existingTrx = PaymentTransaction::where('transaction_no', $ref)->first();
                    if (!$existingTrx && $amt > 0) {
                        PaymentTransaction::create([
                            'transaction_no' => $ref,
                            'user_id' => Auth::id() ?: 1,
                            'amount' => $amt,
                            'points' => $issuedPoints,
                            'payment_method' => $channel,
                            'status' => $trxStatus,
                            'created_at' => $createdAt,
                        ]);
                    } elseif ($existingTrx && ($existingTrx->status !== $trxStatus || ($isMembershipRef && (int)$existingTrx->points !== 0))) {
                        $existingTrx->update([
                            'status' => $trxStatus,
                            'points' => $isMembershipRef ? 0 : $existingTrx->points,
                            'payment_method' => $channel,
                        ]);
                    }

                    // Keep TopupOrder in sync
                    $existing = TopupOrder::where('order_id', $ref)->first();
                    if (!$existing && $amt > 0) {
                        TopupOrder::create([
                            'order_id' => $ref,
                            'user_id' => Auth::id() ?: 1,
                            'amount_idr' => $amt,
                            'points_issued' => $issuedPoints,
                            'conversion_rate' => $isMembershipRef ? 0 : 1,
                            'status' => $topupStatus,
                            'payment_gateway' => 'xenith',
                            'payment_channel' => $channel,
                            'payment_response_text' => json_encode($payin),
                            'created_at' => $createdAt,
                        ]);
                    } elseif ($existing && ($existing->status !== $topupStatus || ($isMembershipRef && (float)$existing->points_issued != 0))) {
                        $existing->update([
                            'status' => $topupStatus,
                            'points_issued' => $isMembershipRef ? 0 : $existing->points_issued,
                            'payment_channel' => $channel,
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // safe fallback
        }

        // 3. Inflow Breakdown: Keanggotaan (Daftar Baru & Perpanjangan) vs Top-Up Verifikasi Dokumen
        $totalInflowGross = 0;
        $totalFeeGateway = 0;
        $totalInflowNet = 0;
        $totalPointsIssued = 0;
        $totalPayinCount = 0;
        $thisMonthInflow = 0;

        // Rekap Keanggotaan: Pendaftaran Anggota Baru (MEMBER-REG-)
        $memberRegCount = 0;
        $memberRegGross = 0;
        $memberRegFee = 0;
        $memberRegNet = 0;

        // Rekap Keanggotaan: Perpanjangan Tahunan (MEMBER-REN-)
        $memberRenCount = 0;
        $memberRenGross = 0;
        $memberRenFee = 0;
        $memberRenNet = 0;

        // Rekap Top-Up Verifikasi Dokumen (Basis Bagi Hasil 50:50)
        $topupCount = 0;
        $topupGross = 0;
        $topupFee = 0;
        $topupNet = 0;
        $topupPointsIssued = 0;

        $classifyRef = function (?string $ref): string {
            $upper = strtoupper(trim((string)$ref));
            if (str_starts_with($upper, 'MEMBER-REG-')) {
                return 'member_reg';
            }
            if (str_starts_with($upper, 'MEMBER-REN-')) {
                return 'member_ren';
            }
            return 'topup';
        };

        try {
            $paidTransactions = collect();
            if (\Illuminate\Support\Facades\Schema::hasTable('payment_transactions')) {
                $paidTransactions = PaymentTransaction::whereIn('status', ['paid', 'success', 'completed', 'settled'])->get();
            }

            if ($paidTransactions->isNotEmpty()) {
                foreach ($paidTransactions as $trx) {
                    // Abaikan transaksi simulasi/testing lama agar rekap kas & bagi hasil 100% riil
                    if ($trx->is_simulated) {
                        continue;
                    }
                    $gross = (float)$trx->amount;
                    $fee = (float)$trx->effective_fee;
                    $net = (float)$trx->effective_net;
                    $cat = $classifyRef($trx->transaction_no);

                    if ($cat === 'member_reg') {
                        $memberRegCount++;
                        $memberRegGross += $gross;
                        $memberRegFee += $fee;
                        $memberRegNet += $net;
                    } elseif ($cat === 'member_ren') {
                        $memberRenCount++;
                        $memberRenGross += $gross;
                        $memberRenFee += $fee;
                        $memberRenNet += $net;
                    } else {
                        $topupCount++;
                        $topupGross += $gross;
                        $topupFee += $fee;
                        $topupNet += $net;
                        $topupPointsIssued += (int)$trx->points;
                    }
                }
            } elseif (\Illuminate\Support\Facades\Schema::hasTable('topup_orders')) {
                // Fallback to topup_orders if payment_transactions has not yet been populated
                $orders = TopupOrder::whereIn('status', ['success', 'paid', 'completed', 'settled'])->get();
                foreach ($orders as $order) {
                    if (strtoupper(trim((string)($order->payment_channel ?? ''))) === 'SIMULATED') {
                        continue;
                    }
                    $gross = (float)($order->final_amount > 0 ? $order->final_amount : $order->amount_idr);
                    $fee = (float)$order->effective_fee;
                    $net = (float)$order->effective_net;
                    $cat = $classifyRef($order->order_id);

                    if ($cat === 'member_reg') {
                        $memberRegCount++;
                        $memberRegGross += $gross;
                        $memberRegFee += $fee;
                        $memberRegNet += $net;
                    } elseif ($cat === 'member_ren') {
                        $memberRenCount++;
                        $memberRenGross += $gross;
                        $memberRenFee += $fee;
                        $memberRenNet += $net;
                    } else {
                        $topupCount++;
                        $topupGross += $gross;
                        $topupFee += $fee;
                        $topupNet += $net;
                        $topupPointsIssued += (int)$order->points_issued;
                    }
                }
            }

            $membershipTotalCount = $memberRegCount + $memberRenCount;
            $membershipTotalGross = $memberRegGross + $memberRenGross;
            $membershipTotalFee = $memberRegFee + $memberRenFee;
            $membershipTotalNet = $memberRegNet + $memberRenNet;

            $totalPayinCount = $membershipTotalCount + $topupCount;
            $totalInflowGross = $membershipTotalGross + $topupGross;
            $totalFeeGateway = $membershipTotalFee + $topupFee;
            $totalInflowNet = $membershipTotalNet + $topupNet;
            $totalPointsIssued = $topupPointsIssued;

            $thisMonthInflow = $totalInflowGross;
        } catch (\Throwable $e) {
            $membershipTotalCount = 0;
            $membershipTotalGross = 0;
            $membershipTotalFee = 0;
            $membershipTotalNet = 0;
        }

        // 4. Outflow (Pencairan / Payout)
        $totalPayoutDisbursed = 0;
        $totalPayoutIppti = 0;
        $totalPayoutBenlaris = 0;
        $pendingPayoutCount = 0;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('payout_transactions')) {
                $totalPayoutDisbursed = (float)PayoutTransaction::whereIn('status', ['success', 'simulated'])->sum('amount');
                $totalPayoutIppti = (float)PayoutTransaction::where('recipient_type', 'IPPTI')
                    ->whereIn('status', ['success', 'simulated'])->sum('amount');
                $totalPayoutBenlaris = (float)PayoutTransaction::where('recipient_type', 'BENLARIS')
                    ->whereIn('status', ['success', 'simulated'])->sum('amount');
                $pendingPayoutCount = PayoutTransaction::whereIn('status', ['pending', 'processing'])->count();
            }
        } catch (\Throwable $e) {
            // fallback
        }

        // 5. Available Balances & Bagi Hasil (50% IPPTI & 50% Benlaris)
        // ATURAN: Bagi hasil 50:50 HANYA dihitung dari Saldo Bersih Top-Up Verifikasi Dokumen.
        // Saldo Keanggotaan (Pendaftaran Baru & Perpanjangan Tahunan) adalah 100% Hak IPPTI.
        $liveAvailable = (float)($balanceData['available_balance'] ?? 0);
        $livePending = (float)($balanceData['pending_balance'] ?? 0);
        $liveTotal = (float)($balanceData['total_balance'] ?? ($liveAvailable + $livePending));

        // Real Net Balance received in Xenith (total kas real termasuk pending settlement)
        $effectiveNetInflow = $totalInflowNet > 0 ? $totalInflowNet : max(0, $totalInflowGross - $totalFeeGateway);
        $realXenithBalance = $liveTotal > 0 ? $liveTotal : ($liveAvailable > 0 ? $liveAvailable : $effectiveNetInflow);

        // Basis Bagi Hasil: MURNI dari Saldo Bersih Top-Up Verifikasi Dokumen
        $splitBaseTopup = max(0, $topupNet);
        $readyToDisburse = max(0, $splitBaseTopup - $totalPayoutDisbursed);

        // 50:50 revenue split calculated EXCLUSIVELY from Top-Up Verifikasi Dokumen Net Balance
        $splitIppti = floor($splitBaseTopup * 0.5);
        $splitBenlaris = floor($splitBaseTopup * 0.5);

        $splitIpptiNet = $splitIppti;
        $splitBenlarisNet = $splitBenlaris;

        $splitIpptiGross = floor($topupGross * 0.5);
        $splitBenlarisGross = floor($topupGross * 0.5);

        $splitIpptiAvailable = floor($readyToDisburse * 0.5);
        $splitBenlarisAvailable = floor($readyToDisburse * 0.5);

        // Total Keseluruhan Hak Masing-Masing Pihak
        $totalIpptiEntitlement = $membershipTotalNet + $splitIppti; // 100% Keanggotaan + 50% Top-Up Verifikasi
        $totalBenlarisEntitlement = $splitBenlaris; // 50% Top-Up Verifikasi saja

        $totalInflow = $totalInflowGross;

        // 6. Bank Accounts & Settings
        $bankSettings = [
            'bank_name_ippti' => Setting::get('bank_name_ippti', 'Bank BCA'),
            'bank_channel_ippti' => Setting::get('bank_channel_ippti', 'CENAIDJA'),
            'bank_account_ippti' => Setting::get('bank_account_ippti', '5555637653'),
            'bank_holder_ippti' => Setting::get('bank_holder_ippti', 'IKATAN PENERJEMAH INDONESIA'),
            
            'bank_name_benlaris' => Setting::get('bank_name_benlaris', 'Bank Mandiri'),
            'bank_channel_benlaris' => Setting::get('bank_channel_benlaris', 'BMRIIDJA'),
            'bank_account_benlaris' => Setting::get('bank_account_benlaris', '1370019283741'),
            'bank_holder_benlaris' => Setting::get('bank_holder_benlaris', 'PT BENLARIS SUKSES INDONESIA'),

            'auto_payout_monthly' => Setting::get('auto_payout_monthly', '1'),
            'min_payout_threshold' => (float)Setting::get('min_payout_threshold', 100000),
        ];

        // 7. Transactions History (Source: payment_transactions) with Category Filter
        $categoryFilter = strtolower(trim((string)$request->query('category', 'all')));
        if (!in_array($categoryFilter, ['all', 'topup', 'membership', 'member_reg', 'member_ren'], true)) {
            $categoryFilter = 'all';
        }

        $categoryCounts = [
            'all' => 0,
            'topup' => 0,
            'membership' => 0,
            'member_reg' => 0,
            'member_ren' => 0,
        ];

        try {
            // Safe auto-seed from legacy topup_orders if payment_transactions is empty
            if (PaymentTransaction::count() === 0 && TopupOrder::count() > 0) {
                foreach (TopupOrder::all() as $to) {
                    PaymentTransaction::firstOrCreate(
                        ['transaction_no' => $to->order_id],
                        [
                            'user_id' => $to->user_id,
                            'amount' => $to->final_amount ?? $to->amount_idr,
                            'points' => (int)$to->points_issued,
                            'payment_method' => $to->payment_channel,
                            'status' => in_array(strtolower((string)$to->status), ['success', 'completed', 'paid']) ? 'paid' : $to->status,
                            'created_at' => $to->created_at,
                        ]
                    );
                }
            }

            $categoryCounts['all'] = PaymentTransaction::count();
            $categoryCounts['member_reg'] = PaymentTransaction::where('transaction_no', 'like', 'MEMBER-REG-%')->count();
            $categoryCounts['member_ren'] = PaymentTransaction::where('transaction_no', 'like', 'MEMBER-REN-%')->count();
            $categoryCounts['membership'] = $categoryCounts['member_reg'] + $categoryCounts['member_ren'];
            $categoryCounts['topup'] = max(0, $categoryCounts['all'] - $categoryCounts['membership']);

            $payinQuery = PaymentTransaction::with('user');
            if ($categoryFilter === 'member_reg') {
                $payinQuery->where('transaction_no', 'like', 'MEMBER-REG-%');
            } elseif ($categoryFilter === 'member_ren') {
                $payinQuery->where('transaction_no', 'like', 'MEMBER-REN-%');
            } elseif ($categoryFilter === 'membership') {
                $payinQuery->where(function ($q) {
                    $q->where('transaction_no', 'like', 'MEMBER-REG-%')
                      ->orWhere('transaction_no', 'like', 'MEMBER-REN-%');
                });
            } elseif ($categoryFilter === 'topup') {
                $payinQuery->where('transaction_no', 'not like', 'MEMBER-REG-%')
                           ->where('transaction_no', 'not like', 'MEMBER-REN-%');
            }

            $payinOrders = $payinQuery
                ->orderBy('created_at', 'desc')
                ->paginate(15, ['*'], 'payin_page');
        } catch (\Throwable $e) {
            $payinOrders = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        }

        try {
            $payoutTransactions = PayoutTransaction::with('user')
                ->orderBy('id', 'desc')
                ->paginate(15, ['*'], 'payout_page');
        } catch (\Throwable $e) {
            $payoutTransactions = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        }

        return view('admin.finance', compact(
            'balanceData',
            'totalInflow',
            'totalInflowGross',
            'totalFeeGateway',
            'totalInflowNet',
            'totalPointsIssued',
            'totalPayinCount',
            'thisMonthInflow',
            'memberRegCount',
            'memberRegGross',
            'memberRegFee',
            'memberRegNet',
            'memberRenCount',
            'memberRenGross',
            'memberRenFee',
            'memberRenNet',
            'membershipTotalCount',
            'membershipTotalGross',
            'membershipTotalFee',
            'membershipTotalNet',
            'topupCount',
            'topupGross',
            'topupFee',
            'topupNet',
            'topupPointsIssued',
            'splitBaseTopup',
            'totalIpptiEntitlement',
            'totalBenlarisEntitlement',
            'totalPayoutDisbursed',
            'totalPayoutIppti',
            'totalPayoutBenlaris',
            'pendingPayoutCount',
            'readyToDisburse',
            'splitIppti',
            'splitBenlaris',
            'splitIpptiGross',
            'splitBenlarisGross',
            'splitIpptiNet',
            'splitBenlarisNet',
            'realXenithBalance',
            'bankSettings',
            'categoryFilter',
            'categoryCounts',
            'payinOrders',
            'payoutTransactions'
        ));
    }

    /**
     * Manual Trigger to Sync Live Xenith Pay Data
     */
    public function syncLiveXenithData(Request $request)
    {
        if (!$this->isFinanceAuthorized()) {
            abort(403);
        }

        try {
            $balance = $this->xenithService->getBalances();
            $payins = $this->xenithService->getPayInsList(1, 100);

            $syncedCount = 0;
            if (!empty($payins['data']) && is_array($payins['data'])) {
                foreach ($payins['data'] as $payin) {
                    $ref = $payin['referenceCode'] ?? $payin['reference_id'] ?? $payin['id'] ?? null;
                    if (!$ref) continue;

                    $rawStatus = strtoupper((string)($payin['status'] ?? 'PENDING'));
                    $isSuccess = in_array($rawStatus, ['COMPLETED', 'SUCCESS', 'PAID', 'SETTLED']);
                    $trxStatus = $isSuccess ? 'paid' : (in_array($rawStatus, ['PENDING', 'PROCESSING']) ? 'pending' : 'failed');
                    $topupStatus = $isSuccess ? 'success' : (in_array($rawStatus, ['PENDING', 'PROCESSING']) ? 'pending' : 'failed');
                    $amt = (float)($payin['amount'] ?? $payin['initiatedAmount'] ?? $payin['totalAmount'] ?? 0);
                    $isMembershipRef = str_starts_with((string)$ref, 'MEMBER-REG-') || str_starts_with((string)$ref, 'MEMBER-REN-');
                    $issuedPoints = $isMembershipRef ? 0 : (int)$amt;
                    $channel = $payin['paymentChannel'] ?? $payin['paymentMethod'] ?? 'Xenith Pay';
                    $createdAt = isset($payin['createdAt']) ? \Carbon\Carbon::parse($payin['createdAt']) : now();

                    // Sync into PaymentTransaction (primary ledger)
                    $existingTrx = PaymentTransaction::where('transaction_no', $ref)->first();
                    if (!$existingTrx && $amt > 0) {
                        PaymentTransaction::create([
                            'transaction_no' => $ref,
                            'user_id' => Auth::id() ?: 1,
                            'amount' => $amt,
                            'points' => $issuedPoints,
                            'payment_method' => $channel,
                            'status' => $trxStatus,
                            'created_at' => $createdAt,
                        ]);
                        $syncedCount++;
                    } elseif ($existingTrx && ($existingTrx->status !== $trxStatus || ($isMembershipRef && (int)$existingTrx->points !== 0))) {
                        $existingTrx->update([
                            'status' => $trxStatus,
                            'points' => $isMembershipRef ? 0 : $existingTrx->points,
                            'payment_method' => $channel,
                        ]);
                    }

                    // Keep TopupOrder in sync
                    $existing = TopupOrder::where('order_id', $ref)->first();
                    if (!$existing && $amt > 0) {
                        TopupOrder::create([
                            'order_id' => $ref,
                            'user_id' => Auth::id() ?: 1,
                            'amount_idr' => $amt,
                            'points_issued' => $issuedPoints,
                            'conversion_rate' => $isMembershipRef ? 0 : 1,
                            'status' => $topupStatus,
                            'payment_gateway' => 'xenith',
                            'payment_channel' => $channel,
                            'payment_response_text' => json_encode($payin),
                            'created_at' => $createdAt,
                        ]);
                    } elseif ($existing && ($existing->status !== $topupStatus || ($isMembershipRef && (float)$existing->points_issued != 0))) {
                        $existing->update([
                            'status' => $topupStatus,
                            'points_issued' => $isMembershipRef ? 0 : $existing->points_issued,
                            'payment_channel' => $channel,
                        ]);
                    }
                }
            }

            $avail = number_format($balance['available_balance'] ?? 0, 0, ',', '.');
            return back()->with('success', "Sinkronisasi berhasil! Saldo Realtime Xenith: Rp {$avail}. ({$syncedCount} transaksi baru diperbarui).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyinkronkan data Xenith: ' . $e->getMessage());
        }
    }

    /**
     * Update Bank Accounts & Auto-Payout Schedule Settings
     */
    public function updateSettings(Request $request)
    {
        if (!$this->isFinanceAuthorized()) {
            abort(403);
        }

        $request->validate([
            'bank_name_ippti' => 'required|string|max:100',
            'bank_channel_ippti' => 'required|string|max:50',
            'bank_account_ippti' => 'required|string|max:100',
            'bank_holder_ippti' => 'required|string|max:150',

            'bank_name_benlaris' => 'required|string|max:100',
            'bank_channel_benlaris' => 'required|string|max:50',
            'bank_account_benlaris' => 'required|string|max:100',
            'bank_holder_benlaris' => 'required|string|max:150',

            'min_payout_threshold' => 'required|numeric|min:10000',
        ]);

        Setting::set('bank_name_ippti', $request->bank_name_ippti);
        Setting::set('bank_channel_ippti', strtoupper($request->bank_channel_ippti));
        Setting::set('bank_account_ippti', preg_replace('/[^0-9]/', '', $request->bank_account_ippti));
        Setting::set('bank_holder_ippti', strtoupper($request->bank_holder_ippti));

        Setting::set('bank_name_benlaris', $request->bank_name_benlaris);
        Setting::set('bank_channel_benlaris', strtoupper($request->bank_channel_benlaris));
        Setting::set('bank_account_benlaris', preg_replace('/[^0-9]/', '', $request->bank_account_benlaris));
        Setting::set('bank_holder_benlaris', strtoupper($request->bank_holder_benlaris));

        Setting::set('auto_payout_monthly', $request->has('auto_payout_monthly') ? '1' : '0');
        Setting::set('min_payout_threshold', (string)$request->min_payout_threshold);

        AuditLog::log('UPDATE_FINANCE_BANK_SETTINGS', Setting::class, 0, [], $request->except('_token'));

        return back()->with('success', 'Pengaturan rekening bank IPPTI & Benlaris serta jadwal payout bulanan berhasil disimpan.');
    }

    /**
     * Trigger Manual 50:50 Split Disbursement
     */
    public function triggerDisbursement(Request $request)
    {
        if (!$this->isFinanceAuthorized()) {
            abort(403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:10000',
        ], [
            'amount.required' => 'Nominal pencairan wajib diisi.',
            'amount.min' => 'Nominal pencairan minimal adalah Rp 10.000.',
        ]);

        $amount = (float)$request->amount;
        $result = $this->xenithService->executeSplitDisbursement($amount, 'manual', Auth::id());

        if ($result['success']) {
            return back()->with('success', $result['message']);
        } else {
            return back()->with('error', $result['message'] ?? 'Gagal memproses pencairan ke rekening.');
        }
    }

    /**
     * Webhook Callback from Xenith Pay for Payout Transactions (/xenith/payout-callback)
     */
    public function handlePayoutCallback(Request $request)
    {
        // 1. Strict Webhook Signature Verification
        $webhookSecret = trim((string)(Setting::get('xenith_webhook_secret') 
            ?: config('services.xenith.webhook_secret') 
            ?: env('XENITH_WEBHOOK_SECRET', '')));

        $receivedSignature = trim((string)($request->header('X-Xenith-Signature') ?? $request->header('x-xenith-signature') ?? ''));
        $receivedTimestamp = trim((string)($request->header('X-Xenith-Timestamp') ?? $request->header('x-xenith-timestamp') ?? ''));

        if (!empty($webhookSecret)) {
            if (empty($receivedSignature) || empty($receivedTimestamp)) {
                \Illuminate\Support\Facades\Log::warning('Xenith Payout Webhook Missing Signature Headers', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);
                return response()->json(['status' => false, 'message' => 'Missing Webhook Signature Headers'], 401);
            }

            $method = strtoupper($request->method());
            $path = '/' . ltrim($request->path(), '/');
            $rawBody = $request->getContent();
            
            $stringToSignLiteral = $method . '\n' . $path . '\n' . $rawBody . '\n' . $receivedTimestamp;
            $stringToSignNewline = $method . "\n" . $path . "\n" . $rawBody . "\n" . $receivedTimestamp;
            $computedLiteral = base64_encode(hash_hmac('sha256', $stringToSignLiteral, $webhookSecret, true));
            $computedNewline = base64_encode(hash_hmac('sha256', $stringToSignNewline, $webhookSecret, true));

            if (!hash_equals($computedLiteral, $receivedSignature) && !hash_equals($computedNewline, $receivedSignature)) {
                \Illuminate\Support\Facades\Log::warning('Xenith Payout Webhook Signature Mismatch', [
                    'received' => $receivedSignature,
                    'path' => $path,
                    'timestamp' => $receivedTimestamp,
                    'ip' => $request->ip(),
                ]);
                return response()->json(['status' => false, 'message' => 'Invalid Webhook Signature'], 401);
            }
        }

        // 2. Process payload
        $data = $request->input('data', []);
        $payoutId = $data['id'] ?? $request->input('id');
        $referenceCode = $data['referenceCode'] ?? $request->input('referenceCode');
        $status = strtolower((string)($data['status'] ?? $request->input('status', '')));

        if (!$referenceCode && !$payoutId) {
            return response()->json(['status' => false, 'message' => 'Missing reference or ID'], 400);
        }

        $payout = PayoutTransaction::where('reference_code', $referenceCode)
            ->orWhere('payout_id', $payoutId)
            ->first();

        if (!$payout) {
            return response()->json(['status' => false, 'message' => 'Payout transaction not found'], 404);
        }

        $normalizedStatus = match ($status) {
            'success', 'completed', 'paid' => 'success',
            'failed', 'rejected', 'cancelled' => 'failed',
            'processing', 'pending' => 'processing',
            default => 'processing',
        };

        $payout->update([
            'status' => $normalizedStatus,
            'fee_amount' => (float)($data['feeAmount'] ?? $payout->fee_amount),
            'raw_response' => json_encode($request->all()),
        ]);

        AuditLog::log('XENITH_PAYOUT_WEBHOOK_UPDATE', PayoutTransaction::class, $payout->id, [], [
            'status' => $normalizedStatus,
            'payout_id' => $payoutId,
        ]);

        return response()->json(['status' => true, 'message' => 'Payout status updated']);
    }
}
