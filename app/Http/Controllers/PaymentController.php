<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\PaymentTransaction;
use App\Models\TopupOrder;
use App\Models\User;
use App\Models\Setting;
use App\Models\AuditLog;

class PaymentController extends Controller
{
    /**
     * Create Payment Session for Translator Self-Service Topup (Xenith Pay Sandbox / Production)
     */
    public function createPayment(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Silakan login terlebih dahulu.'], 401);
        }

        $minTopup = (float)Setting::get('min_topup_amount', 100000);

        $request->validate([
            'amount' => 'required|numeric|min:' . $minTopup,
        ], [
            'amount.required' => 'Nominal top-up wajib diisi.',
            'amount.numeric' => 'Nominal top-up harus berupa angka.',
            'amount.min' => 'Nominal top-up minimal Rp ' . number_format($minTopup, 0, ',', '.') . '.',
        ]);

        $amount = (float)$request->amount;
        $points = (int)$amount;

        $voucherCode = strtoupper(trim((string)$request->input('voucher_code', '')));
        $discountAmount = 0;
        $finalAmount = $amount;

        if (!empty($voucherCode)) {
            $voucher = \App\Models\Voucher::where('code', $voucherCode)->first();
            if ($voucher) {
                $validation = $voucher->isValidForAmount($amount);
                if ($validation['valid']) {
                    $discountAmount = (float)$validation['discount_amount'];
                    $finalAmount = (float)$validation['final_amount'];
                } else {
                    return response()->json([
                        'success' => false,
                        'error' => $validation['message'],
                    ], 422);
                }
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'Kode voucher diskon "' . $voucherCode . '" tidak valid.',
                ], 422);
            }
        }

        $trxNo = 'TOPUP-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));

        return $this->processGatewayCheckout($user, $trxNo, $amount, $points, 'Top-Up Poin Verifikasi Dokumen IPPTI', 'topup', $voucherCode, $discountAmount, $finalAmount);
    }

    /**
     * Create Payment Session for Pro Mode Upgrade Checkout (Same as Topup, 100% points allocated)
     */
    public function createProUpgradePayment(Request $request)
    {
        return $this->createPayment($request);
    }

    /**
     * Create Payment Session for IPPTI Membership Registration or Annual Renewal
     */
    public function createMembershipPayment(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Silakan login terlebih dahulu.'], 401);
        }

        $type = strtolower(trim((string)$request->input('type', 'renewal')));
        if ($type === 'initial' || $type === 'registration') {
            $amount = (float)Setting::get('member_registration_fee', 850000);
            $trxNo = 'MEMBER-REG-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
            $orderType = 'member_registration';
            $productName = 'Biaya Pendaftaran Awal Anggota Baru IPPTI';
        } else {
            $amount = (float)Setting::get('member_renewal_fee', 700000);
            $trxNo = 'MEMBER-REN-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
            $orderType = 'member_renewal';
            $productName = 'Biaya Perpanjangan Tahunan Anggota IPPTI';
        }

        // Pembayaran pendaftaran baru / perpanjangan keanggotaan BUKAN top-up poin (0 poin)
        $points = 0;
        $voucherCode = strtoupper(trim((string)$request->input('voucher_code', '')));
        $discountAmount = 0;
        $finalAmount = $amount;

        if (!empty($voucherCode)) {
            $voucher = \App\Models\Voucher::where('code', $voucherCode)->first();
            if ($voucher) {
                $validation = $voucher->isValidForAmount($amount);
                if ($validation['valid']) {
                    $discountAmount = (float)$validation['discount_amount'];
                    $finalAmount = (float)$validation['final_amount'];
                } else {
                    return response()->json(['success' => false, 'error' => $validation['message']], 422);
                }
            } else {
                return response()->json(['success' => false, 'error' => 'Kode voucher diskon "' . $voucherCode . '" tidak valid.'], 422);
            }
        }

        return $this->processGatewayCheckout($user, $trxNo, $amount, $points, $productName, $orderType, $voucherCode, $discountAmount, $finalAmount);
    }

    /**
     * Generate direct payment gateway checkout URL for initial registration or renewal redirect
     */
    public function generateMembershipPaymentUrl(User $user, string $type = 'initial'): ?string
    {
        try {
            if ($type === 'initial' || $type === 'registration') {
                $amount = (float)Setting::get('member_registration_fee', 850000);
                $trxNo = 'MEMBER-REG-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
                $orderType = 'member_registration';
                $productName = 'Biaya Pendaftaran Awal Anggota Baru IPPTI';
            } else {
                $amount = (float)Setting::get('member_renewal_fee', 700000);
                $trxNo = 'MEMBER-REN-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
                $orderType = 'member_renewal';
                $productName = 'Biaya Perpanjangan Tahunan Anggota IPPTI';
            }

            if ($amount <= 0) {
                return null;
            }

            // Pembayaran keanggotaan tidak menambah saldo poin (points = 0)
            $response = $this->processGatewayCheckout($user, $trxNo, $amount, 0, $productName, $orderType);
            $data = $response->getData(true);
            if (!empty($data['success']) && !empty($data['payment_url'])) {
                return (string)$data['payment_url'];
            }
        } catch (\Throwable $e) {
            // Safe fallback to dashboard if gateway unreachable
        }
        return null;
    }

    /**
     * Check whether a transaction reference or order type is a membership registration/renewal fee
     * (Membership fees must NEVER credit translator point balances).
     */
    private function isMembershipTransaction(?string $refCode, ?string $orderType = null): bool
    {
        $ref = (string) $refCode;
        $type = strtolower((string) $orderType);
        return in_array($type, ['member_registration', 'member_renewal'], true)
            || str_starts_with($ref, 'MEMBER-REG-')
            || str_starts_with($ref, 'MEMBER-REN-');
    }

    /**
     * Internal helper to build Xenith Pay payment link checkout request
     */
    private function processGatewayCheckout($user, $trxNo, $amount, $points, $productName, $orderType = 'topup', $voucherCode = null, $discountAmount = 0, $finalAmount = null)
    {
        $payableAmount = $finalAmount !== null ? (float)$finalAmount : (float)$amount;
        $isMembershipOrder = $this->isMembershipTransaction($trxNo, $orderType);
        $issuedPoints = $isMembershipOrder ? 0 : (int)$points;

        // 1. Create topup order (Ledger Architecture)
        $topupOrder = TopupOrder::create([
            'order_id' => $trxNo,
            'user_id' => $user->id,
            'amount_idr' => $amount,
            'voucher_code' => $voucherCode ?: null,
            'discount_amount' => $discountAmount,
            'final_amount' => $payableAmount,
            'points_issued' => $issuedPoints,
            'conversion_rate' => $isMembershipOrder ? 0.00 : 1.00,
            'status' => 'pending',
            'payment_gateway' => 'xenith',
            'metadata' => json_encode(['order_type' => $orderType, 'voucher_code' => $voucherCode, 'discount_amount' => $discountAmount]),
        ]);

        // 2. Create payment transaction for legacy compatibility
        $transaction = PaymentTransaction::create([
            'transaction_no' => $trxNo,
            'user_id' => $user->id,
            'amount' => $payableAmount,
            'points' => $issuedPoints,
            'status' => 'pending',
        ]);

        // 3. If 100% Free Discount Voucher (payableAmount == 0), settle immediately without gateway redirect!
        if ($payableAmount <= 0) {
            $topupOrder->update([
                'status' => 'success',
                'final_amount' => 0,
            ]);

            $transaction->update([
                'status' => 'paid',
                'amount' => 0,
            ]);

            if ($isMembershipOrder) {
                if ($orderType === 'member_renewal' || str_starts_with((string)$trxNo, 'MEMBER-REN-')) {
                    $durationYears = max(1, (int)Setting::get('member_duration_years', 1));
                    $currentExp = $user->effective_expired_at;
                    if ($currentExp && $currentExp->isFuture()) {
                        $newExp = $currentExp->copy()->addYears($durationYears);
                        $newAct = $user->effective_activated_at ?: now();
                    } else {
                        $newAct = now();
                        $newExp = $newAct->copy()->addYears($durationYears);
                    }
                    $user->update([
                        'activated_at' => $newAct,
                        'expired_at' => $newExp,
                        'masa_aktif' => 'Aktif s/d ' . $newExp->translatedFormat('d F Y'),
                    ]);
                }

                if (!empty($voucherCode)) {
                    $voucher = \App\Models\Voucher::where('code', $voucherCode)->first();
                    if ($voucher) {
                        $voucher->incrementUsage();
                    }
                }

                AuditLog::log('MEMBERSHIP_VOUCHER_100_PERCENT_SUCCESS', TopupOrder::class, $topupOrder->id, [], [
                    'user_id' => $user->id,
                    'order_type' => $orderType,
                    'voucher_code' => $voucherCode,
                    'points_added' => 0,
                ]);

                return response()->json([
                    'success' => true,
                    'is_free' => true,
                    'points' => 0,
                    'message' => "Voucher diskon 100% ({$voucherCode}) berhasil digunakan untuk pembayaran keanggotaan IPPTI! (Pembayaran keanggotaan tidak menambah saldo poin).",
                    'redirect_url' => url('/admin'),
                ]);
            }

            // Top-Up Poin order: credit points directly to user
            $user->increment('points', $issuedPoints);

            // Record point transaction in ledger
            \App\Models\PointTransaction::create([
                'user_id' => $user->id,
                'type' => 'credit',
                'amount' => $issuedPoints,
                'description' => "Top-Up Poin (Gratis Promo Voucher {$voucherCode})",
                'reference_type' => 'topup_voucher_free',
                'reference_id' => $trxNo,
                'idempotency_key' => 'VOUCHER-FREE-' . $trxNo,
            ]);

            // Increment voucher usage
            if (!empty($voucherCode)) {
                $voucher = \App\Models\Voucher::where('code', $voucherCode)->first();
                if ($voucher) {
                    $voucher->incrementUsage();
                }
            }

            AuditLog::log('TOPUP_VOUCHER_100_PERCENT_SUCCESS', TopupOrder::class, $topupOrder->id, [], [
                'user_id' => $user->id,
                'voucher_code' => $voucherCode,
                'points' => $issuedPoints,
            ]);

            return response()->json([
                'success' => true,
                'is_free' => true,
                'points' => $issuedPoints,
                'message' => "Voucher diskon 100% ({$voucherCode}) berhasil digunakan! Saldo {$issuedPoints} poin telah langsung ditambahkan ke akun Anda.",
                'redirect_url' => url('/admin'),
            ]);
        }

        // 4. Fetch Xenith Pay configuration
        $accessKey = Setting::get('xenith_access_key') ?: config('services.xenith.access_key') ?: env('XENITH_ACCESS_KEY', '');
        $secretKey = Setting::get('xenith_secret_key') ?: config('services.xenith.secret_key') ?: env('XENITH_SECRET_KEY', '');
        $env = strtolower((string)(Setting::get('xenith_env') ?: config('services.xenith.env') ?: env('XENITH_ENV', 'production')));

        // Check if Xenith credentials are configured
        if (empty($accessKey) || empty($secretKey)) {
            $simulatedUrl = url('/xenith/return?trx_no=' . $trxNo . '&simulated=true');
            
            $transaction->update([
                'payment_url' => $simulatedUrl,
                'session_id' => 'SIMULATED-' . $trxNo,
            ]);

            return response()->json([
                'success' => true,
                'payment_url' => $simulatedUrl,
                'is_simulated' => true,
                'message' => 'Simulasi Pembayaran (Kredensial Xenith Pay belum dikonfigurasi).',
            ]);
        }

        $isProduction = strtolower($env) === 'production';
        $baseUrl = $isProduction ? 'https://openapi.xenithpay.com' : 'https://openapi.sandbox.xenithpay.com';
        $endpoint = '/v1/payment-links';
        $fullUrl = $baseUrl . $endpoint;

        $appUrl = url('/');
        $redirectUrl = $appUrl . '/xenith/return?trx_no=' . $trxNo;
        $callbackUrl = $appUrl . '/xenith/callback';

        $customerName = trim($user->name ?: 'Penerjemah IPPTI');
        if (strlen($customerName) < 5) {
            $customerName = $customerName . ' IPPTI';
        }

        // Bill the actual discounted final amount
        $payload = [
            'amount' => (int)$payableAmount,
            'currency' => 'IDR',
            'referenceCode' => $trxNo,
            'customerReference' => (string)$user->id,
            'customerName' => substr($customerName, 0, 50),
            'redirectUrl' => $redirectUrl,
            'paymentLinkCallbackUrl' => $callbackUrl,
            'payinCallbackUrl' => $callbackUrl,
        ];

        $jsonBody = json_encode($payload, JSON_UNESCAPED_SLASHES);
        
        $micro = microtime(true);
        $seconds = (int)$micro;
        $fraction = sprintf('%03d', ($micro - $seconds) * 1000);
        $timestamp = gmdate('Y-m-d\TH:i:s', $seconds) . '.' . $fraction . 'Z';
        
        // Build signature: METHOD + "\n" + URI + "\n" + TIMESTAMP + "\n" + BODY
        $signaturePayload = "POST\n" . $endpoint . "\n" . $timestamp . "\n" . $jsonBody;
        $signature = base64_encode(hash_hmac('sha256', $signaturePayload, trim($secretKey), true));

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Xenith-Api-Key' => trim($accessKey),
                'Xenith-Request-Timestamp' => $timestamp,
                'Xenith-Request-Signature' => $signature,
                'X-Idempotency-Key' => $trxNo,
            ])->withBody($jsonBody, 'application/json')->post($fullUrl);

            $resData = $response->json();

            $paymentUrl = $resData['data']['paymentLinkUrl'] 
                ?? $resData['data']['url'] 
                ?? $resData['data']['checkoutUrl'] 
                ?? $resData['paymentLinkUrl'] 
                ?? null;

            // If relative URL or if custom domain https://ippti.sandbox.pymnt.global is used
            if (!empty($paymentUrl) && str_starts_with($paymentUrl, '/')) {
                $paymentUrl = 'https://ippti.sandbox.pymnt.global' . $paymentUrl;
            } elseif (empty($paymentUrl) && !empty($resData['data']['id'])) {
                $paymentUrl = 'https://ippti.sandbox.pymnt.global/checkout/' . $resData['data']['id'];
            }

            if ($response->successful() && !empty($paymentUrl)) {
                $sessionId = $resData['data']['id'] ?? $trxNo;

                $transaction->update([
                    'payment_url' => $paymentUrl,
                    'session_id' => $sessionId,
                ]);

                $topupOrder->update([
                    'metadata' => json_encode(array_merge(['order_type' => $orderType, 'gateway' => 'xenith'], $resData['data'] ?? [])),
                ]);

                return response()->json([
                    'success' => true,
                    'payment_url' => $paymentUrl,
                ]);
            } else {
                $code = $resData['code'] ?? '';
                $rawMsg = $resData['message'] ?? ($resData['error']['message'] ?? '');

                // Detect IP Whitelist restriction from Xenith Pay
                if ($code === 'UNKNOWN_IP_ADDRESS' || stripos($rawMsg, 'IP Address') !== false) {
                    $serverIp = request()->server('SERVER_ADDR') ?: (request()->ip() ?: 'IP Server');
                    $errMsg = "IP Address server ({$serverIp}) belum terdaftar di menu Developer Settings -> IP Whitelist di Dashboard Xenith Pay. Silakan daftarkan IP tersebut agar pembayaran otomatis terbuka.";
                } else {
                    $errMsg = !empty($rawMsg) ? $rawMsg : 'Gagal membuat tautan pembayaran Xenith Pay.';
                }

                return response()->json([
                    'success' => false,
                    'error' => 'Respons Xenith Pay: ' . $errMsg,
                    'details' => $resData,
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Gagal menghubungkan ke Xenith Pay: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Webhook Callback from Xenith Pay (/xenith/callback)
     * Handles idempotency & Pro Activation via point_transactions
     */
    public function handleXenithCallback(Request $request)
    {
        // 1. Strict Webhook Signature Verification according to Xenith Pay docs
        $webhookSecret = trim((string)(Setting::get('xenith_webhook_secret') 
            ?: config('services.xenith.webhook_secret') 
            ?: env('XENITH_WEBHOOK_SECRET', '')));

        $receivedSignature = trim((string)($request->header('X-Xenith-Signature') ?? $request->header('x-xenith-signature') ?? ''));
        $receivedTimestamp = trim((string)($request->header('X-Xenith-Timestamp') ?? $request->header('x-xenith-timestamp') ?? ''));

        if (!empty($webhookSecret)) {
            if (empty($receivedSignature) || empty($receivedTimestamp)) {
                \Illuminate\Support\Facades\Log::warning('Xenith Webhook Missing Signature Headers', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);
                return response()->json(['status' => false, 'message' => 'Missing Webhook Signature Headers'], 401);
            }

            $method = strtoupper($request->method());
            $path = '/' . ltrim($request->path(), '/');
            $rawBody = $request->getContent();
            
            // Check both literal \n and newline format from Xenith docs
            $stringToSignLiteral = $method . '\n' . $path . '\n' . $rawBody . '\n' . $receivedTimestamp;
            $stringToSignNewline = $method . "\n" . $path . "\n" . $rawBody . "\n" . $receivedTimestamp;
            $computedLiteral = base64_encode(hash_hmac('sha256', $stringToSignLiteral, $webhookSecret, true));
            $computedNewline = base64_encode(hash_hmac('sha256', $stringToSignNewline, $webhookSecret, true));

            if (!hash_equals($computedLiteral, $receivedSignature) && !hash_equals($computedNewline, $receivedSignature)) {
                \Illuminate\Support\Facades\Log::warning('Xenith Webhook Signature Mismatch', [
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
        $refCode = $data['referenceCode'] ?? $request->input('referenceCode') ?? $request->input('reference_id');
        $status = strtoupper((string)($data['status'] ?? $request->input('status', '')));

        if (!$refCode) {
            return response()->json(['status' => false, 'message' => 'Reference Code missing'], 400);
        }

        $topupOrder = TopupOrder::where('order_id', $refCode)->first();
        $transaction = PaymentTransaction::where('transaction_no', $refCode)->first();

        if (!$topupOrder && !$transaction) {
            return response()->json(['status' => false, 'message' => 'Transaction order not found'], 404);
        }

        $userId = $topupOrder ? $topupOrder->user_id : $transaction->user_id;
        $orderMeta = ($topupOrder && !empty($topupOrder->metadata)) ? json_decode((string)$topupOrder->metadata, true) : [];
        $orderType = is_array($orderMeta) ? ($orderMeta['order_type'] ?? null) : null;
        $isMembershipOrder = $this->isMembershipTransaction((string)$refCode, $orderType);
        $isMembershipRenewal = str_starts_with((string)$refCode, 'MEMBER-REN-') || $orderType === 'member_renewal';
        $points = $isMembershipOrder ? 0 : (int)($topupOrder ? $topupOrder->points_issued : $transaction->points);

        $isSuccess = in_array($status, ['COMPLETED', 'SUCCESS', 'PAID']);
        $channel = $data['paymentChannel'] ?? $data['paymentMethod'] ?? 'Xenith Pay';
        $rawPayload = json_encode($request->all());

        if ($isSuccess) {
            if ($topupOrder) {
                $feeAmount = (float)($data['feeAmount'] ?? TopupOrder::calculateGatewayFee((float)$topupOrder->amount_idr, $channel));
                $netAmount = (float)($data['netAmount'] ?? max(0, (float)$topupOrder->amount_idr - $feeAmount));

                $topupOrder->update([
                    'status' => 'success',
                    'points_issued' => $points,
                    'payment_channel' => $channel,
                    'fee_amount' => $feeAmount,
                    'net_amount' => $netAmount,
                    'payment_response_text' => $rawPayload,
                ]);

                if (!empty($topupOrder->voucher_code)) {
                    $v = \App\Models\Voucher::where('code', $topupOrder->voucher_code)->first();
                    if ($v) {
                        $v->incrementUsage();
                    }
                }
            }
            if ($transaction) {
                $transaction->update([
                    'status' => 'paid',
                    'points' => $points,
                    'payment_method' => $channel,
                ]);
            }

            $user = User::find($userId);
            if ($user) {
                if ($isMembershipOrder) {
                    // Pembayaran pendaftaran baru & perpanjangan keanggotaan TIDAK menambah saldo poin
                    if ($isMembershipRenewal) {
                        $durationYears = max(1, (int)Setting::get('member_duration_years', 1));
                        $currentExp = $user->effective_expired_at;
                        if ($currentExp && $currentExp->isFuture()) {
                            $newExp = $currentExp->copy()->addYears($durationYears);
                            $newAct = $user->effective_activated_at ?: now();
                        } else {
                            $newAct = now();
                            $newExp = $newAct->copy()->addYears($durationYears);
                        }
                        $user->update([
                            'activated_at' => $newAct,
                            'expired_at' => $newExp,
                            'masa_aktif' => 'Aktif s/d ' . $newExp->translatedFormat('d F Y'),
                        ]);
                    }

                    AuditLog::log(
                        'XENITH_MEMBERSHIP_PAID',
                        TopupOrder::class,
                        $topupOrder ? $topupOrder->id : $transaction->id,
                        [],
                        [
                            'membership_type' => $isMembershipRenewal ? 'renewal' : 'registration',
                            'points_added' => 0,
                            'trx_no' => $refCode,
                            'channel' => $channel,
                        ]
                    );
                } else {
                    // Top-Up Poin: Auto-upgrade account to PRO if user is currently reguler & credit points
                    if ($user->isReguler()) {
                        $user->update(['user_level' => 'pro']);
                    }

                    $idempotencyKey = 'topup_order_' . $refCode;
                    $user->creditPoints(
                        $points,
                        'Topup Poin via Xenith Pay (' . $refCode . ')',
                        'topup',
                        $refCode,
                        $idempotencyKey,
                        ['channel' => $channel, 'raw_response' => $request->all()]
                    );

                    AuditLog::log(
                        'XENITH_TOPUP_PAID',
                        TopupOrder::class,
                        $topupOrder ? $topupOrder->id : $transaction->id,
                        [],
                        ['points' => $user->points, 'added' => $points, 'user_level' => $user->user_level, 'trx_no' => $refCode]
                    );
                }
            }

            return response()->json(['status' => true, 'message' => $isMembershipOrder ? 'Membership payment confirmed (no points added)' : 'Payment successfully credited']);
        } else {
            if ($topupOrder) {
                $topupOrder->update(['status' => strtolower($status) ?: 'failed', 'payment_response_text' => $rawPayload]);
            }
            if ($transaction) {
                $transaction->update(['status' => strtolower($status) ?: 'failed']);
            }
            return response()->json(['status' => true, 'message' => 'Transaction status updated to ' . $status]);
        }
    }

    /**
     * Legacy Callback for iPaymu (/ipaymu/callback)
     */
    public function handleCallback(Request $request)
    {
        return $this->handleXenithCallback($request);
    }

    /**
     * Return Page after payment (/xenith/return)
     */
    public function handleXenithReturn(Request $request)
    {
        $trxNo = $request->input('trx_no') ?? $request->input('referenceCode') ?? $request->input('reference_id');
        $isSimulated = $request->boolean('simulated');

        $transaction = null;
        if ($trxNo) {
            $transaction = PaymentTransaction::where('transaction_no', $trxNo)->first();
            if (!$transaction) {
                $topupOrder = TopupOrder::where('order_id', $trxNo)->first();
                if ($topupOrder) {
                    $transaction = (object)[
                        'transaction_no' => $topupOrder->order_id,
                        'user_id' => $topupOrder->user_id,
                        'amount' => $topupOrder->amount_idr,
                        'points' => $topupOrder->points_issued,
                        'status' => $topupOrder->status === 'success' ? 'paid' : $topupOrder->status,
                        'updated_at' => $topupOrder->updated_at,
                    ];
                }
            }
        }

        // Only allow simulated confirmation in sandbox when no real gateway keys exist AND the transaction was created as SIMULATED-
        $accessKey = Setting::get('xenith_access_key') ?: config('services.xenith.access_key') ?: env('XENITH_ACCESS_KEY', '');
        $xenithEnv = strtolower((string)(Setting::get('xenith_env') ?: config('services.xenith.env') ?: env('XENITH_ENV', 'production')));
        $canSimulate = $isSimulated
            && $xenithEnv !== 'production'
            && empty($accessKey)
            && $transaction
            && isset($transaction->session_id)
            && str_starts_with((string)$transaction->session_id, 'SIMULATED-');

        if ($canSimulate && strtolower($transaction->status) === 'pending') {
            $user = User::find($transaction->user_id);
            if ($user) {
                $isMembershipOrder = $this->isMembershipTransaction((string)$trxNo);
                $isMembershipRenewal = str_starts_with((string)$trxNo, 'MEMBER-REN-');

                if ($isMembershipOrder) {
                    if ($isMembershipRenewal) {
                        $durationYears = max(1, (int)Setting::get('member_duration_years', 1));
                        $currentExp = $user->effective_expired_at;
                        if ($currentExp && $currentExp->isFuture()) {
                            $newExp = $currentExp->copy()->addYears($durationYears);
                            $newAct = $user->effective_activated_at ?: now();
                        } else {
                            $newAct = now();
                            $newExp = $newAct->copy()->addYears($durationYears);
                        }
                        $user->update([
                            'activated_at' => $newAct,
                            'expired_at' => $newExp,
                            'masa_aktif' => 'Aktif s/d ' . $newExp->translatedFormat('d F Y'),
                        ]);
                    }

                    AuditLog::log(
                        'SIMULATED_XENITH_MEMBERSHIP_PAID',
                        PaymentTransaction::class,
                        $transaction->id ?? 0,
                        [],
                        ['membership_type' => $isMembershipRenewal ? 'renewal' : 'registration', 'added_points' => 0, 'trx_no' => $trxNo]
                    );

                    if (method_exists($transaction, 'update')) {
                        $transaction->update(['status' => 'paid', 'points' => 0, 'payment_method' => 'SIMULATED']);
                    }

                    TopupOrder::where('order_id', $trxNo)->update(['status' => 'success', 'points_issued' => 0, 'payment_channel' => 'SIMULATED']);
                } else {
                    if ($user->isReguler()) {
                        $user->update(['user_level' => 'pro']);
                    }

                    $idempotencyKey = 'topup_order_' . $trxNo;
                    $user->creditPoints(
                        $transaction->points,
                        'Simulasi Topup Poin via Xenith Pay (' . $trxNo . ')',
                        'topup',
                        $trxNo,
                        $idempotencyKey,
                        ['simulated' => true]
                    );

                    AuditLog::log(
                        'SIMULATED_XENITH_TOPUP_PAID',
                        PaymentTransaction::class,
                        $transaction->id ?? 0,
                        [],
                        ['added_points' => $transaction->points, 'user_level' => $user->user_level, 'trx_no' => $trxNo]
                    );

                    if (method_exists($transaction, 'update')) {
                        $transaction->update(['status' => 'paid', 'payment_method' => 'SIMULATED']);
                    }

                    TopupOrder::where('order_id', $trxNo)->update(['status' => 'success', 'payment_channel' => 'SIMULATED']);
                }
            }
        }

        return view('payment.return', compact('transaction', 'isSimulated'));
    }

    /**
     * Legacy Return Page for iPaymu (/ipaymu/return)
     */
    public function handleReturn(Request $request)
    {
        return $this->handleXenithReturn($request);
    }
}
