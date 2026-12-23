@extends('layouts.app')

@section('title', 'Laporan Keuangan & Rekap Bagi Hasil - DocVerify IPPTI')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-850 to-slate-900 rounded-2xl p-6 sm:p-8 text-white border border-slate-800 shadow-xl relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-72 h-72 bg-blue-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative z-10">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 tracking-wide uppercase">
                        Admin & Super Admin Treasury IPPTI
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-950/80 text-emerald-300 border border-emerald-800/80 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Xenith Pay Production (Live)
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Laporan Keuangan & Rekap Bagi Hasil</h1>
                <p class="text-slate-400 text-xs sm:text-sm">
                    Pemisahan transparan antara <strong class="text-emerald-300">Saldo Keanggotaan (100% Hak IPPTI)</strong> dan <strong class="text-blue-300">Top-Up Verifikasi Dokumen (Basis Bagi Hasil 50% IPPTI & 50% Benlaris)</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Sync Button -->
                <form action="{{ url('/admin/finance/sync') }}" method="POST" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-emerald-900/30 hover:shadow-emerald-900/50 transition cursor-pointer active:scale-95"
                        title="Tarik data transaksi & saldo terbaru langsung dari server Xenith Pay"
                    >
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Sinkronkan Data Realtime</span>
                    </button>
                </form>

                <div class="flex items-center gap-2 bg-slate-800/90 px-3.5 py-2.5 rounded-xl border border-slate-700 text-xs text-slate-300">
                    <i data-lucide="clock" class="w-4 h-4 text-emerald-400"></i>
                    <span>{{ now()->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 p-4 rounded-xl text-xs sm:text-sm font-semibold flex items-center gap-3">
            <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-500/10 border border-rose-500/25 text-rose-700 p-4 rounded-xl text-xs sm:text-sm font-semibold flex items-center gap-3">
            <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600 flex-shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- 4 Key Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <!-- 1. Live Available Xenith Balance -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Saldo Kas Real Xenith</span>
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i data-lucide="wallet" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-xl sm:text-2xl font-black text-slate-900 font-mono">
                    Rp {{ number_format($realXenithBalance ?? $totalInflowNet, 0, ',', '.') }}
                </h3>
                <div class="mt-1.5 space-y-0.5 text-[11px] font-medium">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1 text-emerald-600 font-bold">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Tersedia: Rp {{ number_format($balanceData['available_balance'] ?? $realXenithBalance, 0, ',', '.') }}
                        </span>
                        <span class="text-slate-400 font-mono">{{ $totalPayinCount }} Trx Riil</span>
                    </div>
                    @if(($balanceData['pending_balance'] ?? 0) > 0)
                        <div class="text-amber-600 font-bold font-mono text-[10px]">
                            Pending Settlement: Rp {{ number_format($balanceData['pending_balance'], 0, ',', '.') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. Rekap Saldo Keanggotaan (100% Hak IPPTI) -->
        <div class="bg-white rounded-2xl p-5 border border-purple-200/80 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-purple-700 uppercase tracking-wider">Saldo Keanggotaan</span>
                <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-xl sm:text-2xl font-black text-purple-800 font-mono">
                    Rp {{ number_format($membershipTotalNet, 0, ',', '.') }}
                </h3>
                <div class="mt-1.5 flex items-center justify-between text-[11px]">
                    <span class="text-purple-700 font-bold">100% Hak IPPTI (Non-Bagi Hasil)</span>
                    <span class="text-slate-400 font-mono">{{ $membershipTotalCount }} Trx</span>
                </div>
            </div>
        </div>

        <!-- 3. Rekap Top-Up Verifikasi Dokumen (Basis Bagi Hasil) -->
        <div class="bg-white rounded-2xl p-5 border border-emerald-200/80 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Saldo Top-Up Verifikasi</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="coins" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-xl sm:text-2xl font-black text-emerald-700 font-mono">
                    Rp {{ number_format($topupNet, 0, ',', '.') }}
                </h3>
                <div class="mt-1.5 flex items-center justify-between text-[11px]">
                    <span class="text-emerald-600 font-bold">Basis Bagi Hasil 50:50</span>
                    <span class="text-slate-400 font-mono">{{ $topupCount }} Trx</span>
                </div>
            </div>
        </div>

        <!-- 4. Hak Bagi Hasil Benlaris (50% Khusus Top-Up) -->
        <div class="bg-white rounded-2xl p-5 border border-blue-200/80 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-blue-700 uppercase tracking-wider">Bagi Hasil Benlaris (50%)</span>
                <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
                    <i data-lucide="building-2" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-3">
                <h3 class="text-xl sm:text-2xl font-black text-blue-700 font-mono">
                    Rp {{ number_format($splitBenlaris, 0, ',', '.') }}
                </h3>
                <div class="mt-1.5 flex items-center justify-between text-[11px]">
                    <span class="text-blue-600 font-bold">Hanya 50% dari Top-Up</span>
                    <span class="text-slate-400 font-mono">{{ $topupCount }} Trx</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Dedicated 2-Column Breakdown: Keanggotaan (Daftar Baru vs Perpanjangan) & Top-Up Verifikasi Dokumen -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Left: Rekap Saldo Keanggotaan IPPTI -->
        <div class="bg-white rounded-2xl p-6 border border-purple-200/80 shadow-xs space-y-5">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-purple-600 text-white uppercase tracking-wider">100% Hak IPPTI</span>
                        <span class="text-[11px] font-bold text-purple-700">Tidak Dibagi Hasil</span>
                    </div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 flex items-center gap-2 pt-1">
                        <i data-lucide="id-card" class="w-5 h-5 text-purple-600"></i>
                        <span>Rekap Saldo Keanggotaan IPPTI</span>
                    </h2>
                    <p class="text-xs text-slate-500">Dipisahkan antara Pendaftaran Anggota Baru dan Perpanjangan Tahunan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Sub-Card: Pendaftaran Anggota Baru -->
                <div class="bg-purple-50/70 rounded-xl p-4 border border-purple-200/70 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold text-purple-900 uppercase tracking-wide">Daftar Anggota Baru</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-200/80 text-purple-900 font-mono">{{ $memberRegCount }} Trx</span>
                    </div>
                    <div class="text-lg font-black text-purple-800 font-mono">
                        Rp {{ number_format($memberRegNet, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-slate-600 space-y-1 pt-1 border-t border-purple-200/60">
                        <div class="flex justify-between">
                            <span>Bruto:</span>
                            <span class="font-mono font-bold text-slate-800">Rp {{ number_format($memberRegGross, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Fee Gateway:</span>
                            <span class="font-mono font-bold text-rose-600">-Rp {{ number_format($memberRegFee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Kode Ref:</span>
                            <span class="font-mono text-[10px] text-purple-700 font-bold">MEMBER-REG-*</span>
                        </div>
                    </div>
                </div>

                <!-- Sub-Card: Perpanjangan Tahunan -->
                <div class="bg-amber-50/70 rounded-xl p-4 border border-amber-200/70 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold text-amber-900 uppercase tracking-wide">Perpanjangan Tahunan</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200/80 text-amber-900 font-mono">{{ $memberRenCount }} Trx</span>
                    </div>
                    <div class="text-lg font-black text-amber-800 font-mono">
                        Rp {{ number_format($memberRenNet, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-slate-600 space-y-1 pt-1 border-t border-amber-200/60">
                        <div class="flex justify-between">
                            <span>Bruto:</span>
                            <span class="font-mono font-bold text-slate-800">Rp {{ number_format($memberRenGross, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Fee Gateway:</span>
                            <span class="font-mono font-bold text-rose-600">-Rp {{ number_format($memberRenFee, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Kode Ref:</span>
                            <span class="font-mono text-[10px] text-amber-700 font-bold">MEMBER-REN-*</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Total Keanggotaan Footer -->
            <div class="bg-slate-900 text-white rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold text-purple-300 uppercase tracking-wider">Total Saldo Bersih Keanggotaan (100% IPPTI)</p>
                    <p class="text-[11px] text-slate-400">Bruto Rp {{ number_format($membershipTotalGross, 0, ',', '.') }} • Fee -Rp {{ number_format($membershipTotalFee, 0, ',', '.') }} ({{ $membershipTotalCount }} transaksi)</p>
                </div>
                <div class="text-xl font-black text-purple-300 font-mono">
                    Rp {{ number_format($membershipTotalNet, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Right: Rekap Saldo Top-Up Verifikasi Dokumen -->
        <div class="bg-white rounded-2xl p-6 border border-emerald-200/80 shadow-xs space-y-5">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white uppercase tracking-wider">Basis Bagi Hasil 50:50</span>
                        <span class="text-[11px] font-bold text-emerald-700">IPPTI 50% & Benlaris 50%</span>
                    </div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 flex items-center gap-2 pt-1">
                        <i data-lucide="file-check-2" class="w-5 h-5 text-emerald-600"></i>
                        <span>Rekap Saldo Top-Up Verifikasi Dokumen</span>
                    </h2>
                    <p class="text-xs text-slate-500">Hanya pemasukan dari top-up poin verifikasi dokumen yang menjadi dasar pembagian hasil.</p>
                </div>
            </div>

            <div class="bg-emerald-50/70 rounded-xl p-4 border border-emerald-200/70 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-emerald-900 uppercase">Saldo Bersih Top-Up Verifikasi</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-200/80 text-emerald-900 font-mono">{{ $topupCount }} Transaksi Lunas</span>
                </div>
                <div class="text-2xl font-black text-emerald-700 font-mono">
                    Rp {{ number_format($topupNet, 0, ',', '.') }}
                </div>
                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-emerald-200/60 text-[11px]">
                    <div>
                        <span class="text-slate-500 block">Bruto Top-Up</span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($topupGross, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block">Fee Gateway</span>
                        <span class="font-mono font-bold text-rose-600">-Rp {{ number_format($topupFee, 0, ',', '.') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block">Poin Diterbitkan</span>
                        <span class="font-mono font-bold text-amber-700">{{ number_format($topupPointsIssued, 0, ',', '.') }} Poin</span>
                    </div>
                </div>
            </div>

            <!-- 50:50 Split Preview Box -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="bg-emerald-950 text-white rounded-xl p-3.5 border border-emerald-800 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold text-emerald-300 uppercase">Bagi Hasil IPPTI (50%)</p>
                        <p class="text-[10px] text-emerald-200/70">Dari Top-Up Verifikasi</p>
                    </div>
                    <span class="text-base font-black text-emerald-300 font-mono">Rp {{ number_format($splitIppti, 0, ',', '.') }}</span>
                </div>
                <div class="bg-blue-950 text-white rounded-xl p-3.5 border border-blue-800 flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-bold text-blue-300 uppercase">Bagi Hasil Benlaris (50%)</p>
                        <p class="text-[10px] text-blue-200/70">Dari Top-Up Verifikasi</p>
                    </div>
                    <span class="text-base font-black text-blue-300 font-mono">Rp {{ number_format($splitBenlaris, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Skema Biaya Potongan Gateway & Aturan Bagi Hasil Info Banner -->
    <div class="bg-slate-900 rounded-2xl p-4 sm:p-5 text-white border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center flex-shrink-0 border border-amber-500/30">
                <i data-lucide="info" class="w-5 h-5"></i>
            </div>
            <div>
                <h4 class="text-sm font-bold text-white">Aturan Bagi Hasil & Skema Potongan Biaya Gateway</h4>
                <p class="text-xs text-slate-400 mt-0.5">
                    Bagi hasil <strong class="text-white">50% IPPTI & 50% Benlaris HANYA diambil dari Saldo Bersih Top-Up Verifikasi Dokumen</strong>. Biaya pendaftaran anggota baru & perpanjangan keanggotaan adalah <strong class="text-purple-300">100% milik IPPTI</strong>.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-xs flex-shrink-0">
            <div class="bg-slate-800/90 px-3.5 py-2 rounded-xl border border-slate-700">
                <span class="text-slate-400 font-semibold">QRIS: </span>
                <span class="text-emerald-400 font-bold font-mono">Rp 500 + 0,7%</span>
            </div>
            <div class="bg-slate-800/90 px-3.5 py-2 rounded-xl border border-slate-700">
                <span class="text-slate-400 font-semibold">Transfer VA Bank: </span>
                <span class="text-blue-400 font-bold font-mono">Rp 4.000 (Flat)</span>
            </div>
        </div>
    </div>

    <!-- Rekapitulasi Pembagian Hasil 50:50 & Rekening Tujuan -->
    <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div class="space-y-0.5">
                <h2 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                    <i data-lucide="pie-chart" class="w-5 h-5 text-emerald-600"></i>
                    <span>Rekapitulasi Hak & Bagi Hasil (Khusus Top-Up Verifikasi Dokumen)</span>
                </h2>
                <p class="text-xs text-slate-500">
                    Dasar bagi hasil 50:50: <strong>Saldo Bersih Top-Up Verifikasi Dokumen (Rp {{ number_format($splitBaseTopup, 0, ',', '.') }})</strong>. Saldo Keanggotaan (Rp {{ number_format($membershipTotalNet, 0, ',', '.') }}) masuk 100% ke rekening IPPTI.
                </p>
            </div>
            <button
                type="button"
                onclick="document.getElementById('form-bank-settings').classList.toggle('hidden')"
                class="flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition cursor-pointer self-start sm:self-auto"
            >
                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                <span>Kelola Data Rekening</span>
            </button>
        </div>

        <!-- 2 Visual Cards for IPPTI & Benlaris -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- IPPTI Card -->
            <div class="bg-gradient-to-br from-emerald-50/90 to-teal-50/50 rounded-2xl p-5 border border-emerald-200/80 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-600 text-white uppercase tracking-wider">
                            IPPTI
                        </span>
                        <span class="text-xs font-bold text-emerald-950">Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia</span>
                    </div>
                    <i data-lucide="landmark" class="w-5 h-5 text-emerald-600 flex-shrink-0"></i>
                </div>

                <div class="bg-white/85 backdrop-blur-xs p-4 rounded-xl border border-emerald-100 space-y-2.5">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-600">Bagi Hasil Top-Up Verifikasi (50%):</span>
                        <span class="font-extrabold text-emerald-700 font-mono">Rp {{ number_format($splitIppti, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-600">Saldo Keanggotaan (100% Hak IPPTI):</span>
                        <span class="font-extrabold text-purple-700 font-mono">Rp {{ number_format($membershipTotalNet, 0, ',', '.') }}</span>
                    </div>
                    <div class="h-px bg-emerald-200/80"></div>
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-extrabold text-slate-800">Total Keseluruhan Hak IPPTI:</span>
                        <span class="text-xl font-black text-emerald-700 font-mono">Rp {{ number_format($totalIpptiEntitlement, 0, ',', '.') }}</span>
                    </div>
                    <div class="h-px bg-emerald-100"></div>
                    <div class="text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Bank:</span>
                            <span class="font-bold text-slate-800">{{ $bankSettings['bank_name_ippti'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Rekening:</span>
                            <span class="font-mono font-black text-slate-900">{{ $bankSettings['bank_account_ippti'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Atas Nama:</span>
                            <span class="font-bold text-slate-800">{{ $bankSettings['bank_holder_ippti'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Benlaris Card -->
            <div class="bg-gradient-to-br from-blue-50/90 to-indigo-50/50 rounded-2xl p-5 border border-blue-200/80 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-blue-600 text-white uppercase tracking-wider">
                            Benlaris (50% Top-Up)
                        </span>
                        <span class="text-xs font-bold text-blue-950">PT Benlaris Sukses Indonesia</span>
                    </div>
                    <i data-lucide="building-2" class="w-5 h-5 text-blue-600 flex-shrink-0"></i>
                </div>

                <div class="bg-white/85 backdrop-blur-xs p-4 rounded-xl border border-blue-100 space-y-2.5">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-600">Bagi Hasil Top-Up Verifikasi (50%):</span>
                        <span class="font-extrabold text-blue-700 font-mono">Rp {{ number_format($splitBenlaris, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-600">Saldo Keanggotaan (Non-Bagi Hasil):</span>
                        <span class="font-bold text-slate-400 font-mono">Rp 0 (0%)</span>
                    </div>
                    <div class="h-px bg-blue-200/80"></div>
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-extrabold text-slate-800">Total Keseluruhan Hak Benlaris:</span>
                        <span class="text-xl font-black text-blue-700 font-mono">Rp {{ number_format($totalBenlarisEntitlement, 0, ',', '.') }}</span>
                    </div>
                    <div class="h-px bg-blue-100"></div>
                    <div class="text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Bank:</span>
                            <span class="font-bold text-slate-800">{{ $bankSettings['bank_name_benlaris'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Rekening:</span>
                            <span class="font-mono font-black text-slate-900">{{ $bankSettings['bank_account_benlaris'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Atas Nama:</span>
                            <span class="font-bold text-slate-800">{{ $bankSettings['bank_holder_benlaris'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Collapsible Bank Account Form for updating bank details -->
        <div id="form-bank-settings" class="hidden pt-4 border-t border-slate-100">
            <form action="/admin/finance/settings" method="POST" class="space-y-5 bg-slate-50 p-5 rounded-2xl border border-slate-200/80">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- IPPTI Settings -->
                    <div class="space-y-3 bg-white p-4 rounded-xl border border-slate-200">
                        <h4 class="text-xs font-black text-emerald-800 uppercase tracking-wider">Ubah Rekening IPPTI</h4>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Bank</label>
                            <input type="text" name="bank_name_ippti" value="{{ $bankSettings['bank_name_ippti'] }}" required class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Bank Channel Code</label>
                            <input type="text" name="bank_channel_ippti" value="{{ $bankSettings['bank_channel_ippti'] }}" required class="w-full px-3 py-1.5 text-xs font-mono font-bold rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor Rekening</label>
                            <input type="text" name="bank_account_ippti" value="{{ $bankSettings['bank_account_ippti'] }}" required class="w-full px-3 py-1.5 text-xs font-mono font-bold rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Atas Nama Rekening</label>
                            <input type="text" name="bank_holder_ippti" value="{{ $bankSettings['bank_holder_ippti'] }}" required class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-500 focus:outline-none" />
                        </div>
                    </div>

                    <!-- Benlaris Settings -->
                    <div class="space-y-3 bg-white p-4 rounded-xl border border-slate-200">
                        <h4 class="text-xs font-black text-blue-800 uppercase tracking-wider">Ubah Rekening Benlaris (50% Top-Up)</h4>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Bank</label>
                            <input type="text" name="bank_name_benlaris" value="{{ $bankSettings['bank_name_benlaris'] }}" required class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Bank Channel Code</label>
                            <input type="text" name="bank_channel_benlaris" value="{{ $bankSettings['bank_channel_benlaris'] }}" required class="w-full px-3 py-1.5 text-xs font-mono font-bold rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nomor Rekening</label>
                            <input type="text" name="bank_account_benlaris" value="{{ $bankSettings['bank_account_benlaris'] }}" required class="w-full px-3 py-1.5 text-xs font-mono font-bold rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Atas Nama Rekening</label>
                            <input type="text" name="bank_holder_benlaris" value="{{ $bankSettings['bank_holder_benlaris'] }}" required class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-500 focus:outline-none" />
                        </div>
                    </div>
                </div>

                <input type="hidden" name="min_payout_threshold" value="{{ (int)$bankSettings['min_payout_threshold'] }}" />

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('form-bank-settings').classList.add('hidden')" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl text-xs transition">
                        Tutup
                    </button>
                    <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Perubahan Rekening</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Riwayat Transaksi Pembayaran Masuk (Inflow) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="border-b border-slate-200 p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <h3 class="text-lg font-extrabold text-slate-900 flex items-center gap-2">
                        <i data-lucide="receipt" class="w-5 h-5 text-emerald-600"></i>
                        <span>Riwayat Transaksi Pembayaran Masuk (Real Xenith Production)</span>
                    </h3>
                    <p class="text-xs text-slate-500">Daftar seluruh pembayaran keanggotaan & top-up verifikasi dokumen lengkap dengan potongan fee gateway dan nominal bersih.</p>
                </div>
                <div class="text-xs font-bold text-slate-500">
                    Ditampilkan: <span class="text-slate-900 font-mono font-black">{{ $payinOrders->total() ?? 0 }} Transaksi</span>
                </div>
            </div>

            <!-- Category Filter Pills -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ url('/admin/finance?category=all') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($categoryFilter ?? 'all') === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua <span class="ml-1 opacity-75 font-mono">({{ $categoryCounts['all'] ?? 0 }})</span>
                </a>
                <a href="{{ url('/admin/finance?category=topup') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($categoryFilter ?? 'all') === 'topup' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200' }}">
                    Top-Up Verifikasi <span class="ml-1 opacity-75 font-mono">({{ $categoryCounts['topup'] ?? 0 }})</span>
                </a>
                <a href="{{ url('/admin/finance?category=membership') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($categoryFilter ?? 'all') === 'membership' ? 'bg-purple-600 text-white shadow-xs' : 'bg-purple-50 text-purple-700 hover:bg-purple-100 border border-purple-200' }}">
                    Semua Keanggotaan <span class="ml-1 opacity-75 font-mono">({{ $categoryCounts['membership'] ?? 0 }})</span>
                </a>
                <a href="{{ url('/admin/finance?category=member_reg') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($categoryFilter ?? 'all') === 'member_reg' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200' }}">
                    Daftar Baru <span class="ml-1 opacity-75 font-mono">({{ $categoryCounts['member_reg'] ?? 0 }})</span>
                </a>
                <a href="{{ url('/admin/finance?category=member_ren') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ ($categoryFilter ?? 'all') === 'member_ren' ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' }}">
                    Perpanjangan <span class="ml-1 opacity-75 font-mono">({{ $categoryCounts['member_ren'] ?? 0 }})</span>
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider font-bold">
                            <th class="py-3 px-4">No. Pesanan</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4">Nama Penerjemah</th>
                            <th class="py-3 px-4">Nominal Bruto</th>
                            <th class="py-3 px-4">Fee Gateway</th>
                            <th class="py-3 px-4">Nominal Bersih</th>
                            <th class="py-3 px-4">Poin / Peruntukan</th>
                            <th class="py-3 px-4">Metode / Saluran</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($payinOrders as $order)
                            @php
                                $trxCat = $order->transaction_category ?? 'topup';
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">{{ $order->transaction_no ?? $order->order_id }}</td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($trxCat === 'member_reg')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-purple-100 text-purple-800 border border-purple-200">
                                            Daftar Anggota Baru
                                        </span>
                                    @elseif($trxCat === 'member_ren')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200">
                                            Perpanjangan Tahunan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            Top-Up Verifikasi
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 space-y-0.5">
                                    <p class="font-bold text-slate-900">{{ $order->user->name ?? '-' }}</p>
                                    <p class="text-[10px] text-slate-500 font-mono">No. Anggota: {{ $order->user->sk_number ?? '-' }}</p>
                                </td>
                                <td class="py-3.5 px-4 font-black text-slate-900 font-mono whitespace-nowrap">
                                    Rp {{ number_format($order->amount ?? $order->amount_idr, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 font-bold text-rose-600 font-mono whitespace-nowrap">
                                    -Rp {{ number_format($order->effective_fee, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 font-black text-emerald-700 font-mono whitespace-nowrap">
                                    Rp {{ number_format($order->effective_net, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 font-bold whitespace-nowrap">
                                    @if($trxCat === 'member_reg' || $trxCat === 'member_ren')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            100% IPPTI (0 Poin)
                                        </span>
                                    @else
                                        <span class="text-slate-900">+{{ number_format($order->points ?? ($order->points_issued ?? 0), 0, ',', '.') }} Poin</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if($order->is_simulated)
                                        <span class="px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-200 text-slate-600 uppercase font-mono" title="Transaksi simulasi lama — tidak dihitung dalam kas riil & bagi hasil">
                                            SIMULASI (NON-KAS)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-100 text-slate-800 uppercase font-mono">
                                            {{ $order->payment_method ?: ($order->payment_channel ?: 'QRIS') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    @if(in_array(strtolower($order->status), ['success', 'paid', 'completed', 'settled']))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">
                                            <i data-lucide="check" class="w-3 h-3"></i> Lunas
                                        </span>
                                    @elseif(in_array(strtolower($order->status), ['pending', 'processing']))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                            <i data-lucide="clock" class="w-3 h-3"></i> Menunggu
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                            <i data-lucide="x" class="w-3 h-3"></i> {{ in_array(strtolower($order->status), ['failed', 'batal']) ? 'Batal' : ucfirst($order->status) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 font-medium whitespace-nowrap">
                                    {{ $order->created_at ? $order->created_at->translatedFormat('d/m/Y H:i') . ' WIB' : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-10 text-center text-slate-400 font-medium">
                                    Belum ada transaksi masuk untuk kategori ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $payinOrders->appends(request()->except('payin_page'))->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
