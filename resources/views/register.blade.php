<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DocVerify IPPTI - Pendaftaran & Klaim Anggota IPPTI</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: "Plus Jakarta Sans", sans-serif;
        }
        @keyframes blob {
            0% { transform: translate(0px, 0px) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.08); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
            100% { transform: translate(0px, 0px) scale(1); }
        }
        .animate-blob {
            animation: blob 8s infinite alternate ease-in-out;
        }
        .animation-delay-2000 { animation-delay: 2s; }
    </style>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
@php
    $isClaimMode = strtolower((string)old('registration_mode', request()->query('mode', 'new'))) === 'claim';
    $regFeeAmount = (float)($registrationFee ?? \App\Models\Setting::get('member_registration_fee', 850000));
    $renewFeeAmount = (float)($renewalFee ?? \App\Models\Setting::get('member_renewal_fee', 700000));
    $durationYears = (int)\App\Models\Setting::get('member_duration_years', 1);
@endphp
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center py-10 sm:px-6 lg:px-8 relative overflow-x-hidden">

    <!-- Background Decorative Blurs -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-emerald-500 rounded-full mix-blend-multiply filter blur-[120px] opacity-10 animate-blob pointer-events-none"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-teal-500 rounded-full mix-blend-multiply filter blur-[120px] opacity-10 animate-blob animation-delay-2000 pointer-events-none"></div>

    <div class="sm:mx-auto sm:w-full sm:max-w-2xl z-10 text-center px-4">
        <div class="flex justify-center items-center gap-3">
            <a href="/" class="flex items-center gap-3">
                <img src="/ippti-logo.jpg" alt="IPPTI Logo" class="h-11 w-auto rounded-lg bg-white p-0.5 object-contain shadow-md" />
                <span class="text-2xl font-extrabold text-white tracking-tight">DocVerify IPPTI</span>
            </a>
        </div>
        <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-400 text-xs font-bold uppercase tracking-wider mt-4">
            <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
            <span>Registrasi Keanggotaan & Aktivasi Anggota Lama</span>
        </div>
        <h2 id="page-heading" class="mt-3 text-center text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
            {{ $isClaimMode ? 'Klaim Akun Anggota Lama IPPTI' : 'Pendaftaran Anggota Baru IPPTI' }}
        </h2>
        <p class="mt-2 text-center text-xs sm:text-sm text-slate-400 max-w-xl mx-auto leading-relaxed">
            Portal keanggotaan resmi <strong class="text-slate-200">IPPTI (Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia)</strong>. Sudah punya akun aktif?
            <a href="/login" class="font-bold text-emerald-400 hover:text-emerald-300 hover:underline transition-all duration-200">
                Masuk (Login) di sini
            </a>
        </p>
    </div>

    <div class="mt-7 sm:mx-auto sm:w-full sm:max-w-2xl z-10 px-4 sm:px-0">
        <div class="bg-slate-900/85 backdrop-blur-2xl py-7 px-5 shadow-2xl rounded-3xl border border-slate-800/90 sm:px-9 space-y-6">

            <!-- ========================================== -->
            <!-- MODE SWITCHER: ANGGOTA BARU vs KLAIM LAMA  -->
            <!-- ========================================== -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-1.5 bg-slate-950/90 border border-slate-800 rounded-2xl">
                <button
                    type="button"
                    id="tab-btn-new"
                    onclick="switchRegistrationMode('new')"
                    class="flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl text-left transition-all cursor-pointer {{ !$isClaimMode ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-950/40' : 'text-slate-400 hover:text-white hover:bg-slate-800/70' }}"
                >
                    <i data-lucide="user-plus" class="w-4.5 h-4.5 flex-shrink-0"></i>
                    <div>
                        <div class="text-xs font-extrabold leading-tight">Daftar Anggota Baru</div>
                        <div class="text-[10px] opacity-85 font-medium mt-0.5">Biaya Rp {{ number_format($regFeeAmount, 0, ',', '.') }}</div>
                    </div>
                </button>

                <button
                    type="button"
                    id="tab-btn-claim"
                    onclick="switchRegistrationMode('claim')"
                    class="flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl text-left transition-all cursor-pointer {{ $isClaimMode ? 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-950/40' : 'text-slate-300 hover:text-white bg-slate-900/60 hover:bg-slate-800/80 border border-amber-500/30' }}"
                >
                    <i data-lucide="badge-check" class="w-4.5 h-4.5 flex-shrink-0"></i>
                    <div>
                        <div class="text-xs font-extrabold leading-tight">Klaim Anggota Lama</div>
                        <div class="text-[10px] font-bold mt-0.5 {{ $isClaimMode ? 'text-slate-900' : 'text-amber-300' }}">Biaya Rp 0 (Gratis Aktivasi)</div>
                    </div>
                </button>
            </div>

            <!-- Global Server Validation Alerts -->
            @if(session('already_registered') || (isset($errors) && $errors->has('sk_number') && str_contains($errors->first('sk_number'), 'sudah terdaftar')))
                <div class="bg-amber-500/10 border border-amber-500/25 text-amber-300 p-4 rounded-xl text-xs text-center font-semibold leading-relaxed space-y-2">
                    <p class="text-sm font-bold text-amber-200">Anda sudah terdaftar, silahkan login</p>
                    <p class="text-slate-400 text-[11px]">Nomor anggota ini sudah memiliki akun aktif di DocVerify IPPTI.</p>
                    <div class="pt-1">
                        <a href="/login" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold text-xs transition shadow-sm">
                            <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                            <span>Masuk ke Akun (Login)</span>
                        </a>
                    </div>
                </div>
            @elseif($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/20 text-rose-400 p-4 rounded-xl text-xs text-left font-semibold leading-relaxed space-y-1">
                    @foreach($errors->all() as $err)
                        <div class="flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0"></i>
                            <span>{{ $err }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- ========================================================== -->
            <!-- PANEL 1: KLAIM ANGGOTA LAMA (BIAYA Rp 0, TETAP PERPANJANGAN) -->
            <!-- ========================================================== -->
            <div id="panel-claim" class="space-y-6 {{ $isClaimMode ? '' : 'hidden' }}">
                <!-- Info Banner Klaim Anggota Lama -->
                <div class="bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-4 flex items-start gap-3 text-left">
                    <div class="p-2 bg-emerald-500/20 text-emerald-400 rounded-xl flex-shrink-0 mt-0.5">
                        <i data-lucide="badge-check" class="w-5 h-5"></i>
                    </div>
                    <div class="text-xs text-slate-300 space-y-1.5 leading-relaxed flex-1">
                        <p class="font-bold text-white text-sm">Aktivasi / Klaim Akun Anggota Lama IPPTI</p>
                        <p>
                            Khusus anggota IPPTI lama yang sudah terdaftar di database keanggotaan:<br>
                            1. Masukkan <strong class="text-white">Nomor Anggota IPPTI</strong> lalu klik <strong class="text-emerald-400">Cek & Muat Data Lama</strong> — data lama Anda akan tampil otomatis.<br>
                            2. Isi <strong class="text-white">Alamat Email Aktif</strong> dan buat <strong class="text-white">Password Login</strong>.<br>
                            3. <strong class="text-emerald-300">Tidak dikenakan biaya pendaftaran (Biaya Rp 0 / Gratis)</strong>, namun tetap mengikuti siklus <strong class="text-blue-300">perpanjangan keanggotaan tahunan (Rp {{ number_format($renewFeeAmount, 0, ',', '.') }}/tahun)</strong>. Pengurus Admin IPPTI dapat merevisi tanggal expired sesuai data keanggotaan lama Anda.
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1 text-[11px]">
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-950/90 border border-emerald-500/40 text-emerald-300 font-extrabold">
                                Biaya Klaim Anggota Lama: Rp 0 (Gratis)
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-950/70 border border-slate-800 text-blue-300 font-bold">
                                Perpanjangan Tahunan: Rp {{ number_format($renewFeeAmount, 0, ',', '.') }} / Tahun
                            </span>
                        </div>
                    </div>
                </div>

                <div id="claim-js-error" class="hidden bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed"></div>

                <form id="form-claim" class="space-y-5" action="/register" method="POST" onsubmit="return validateClaimForm()">
                    @csrf
                    <input type="hidden" name="registration_mode" value="claim" />

                    <!-- Langkah 1: Nomor Anggota IPPTI -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-2 border-b border-slate-800 pb-2">
                            <span class="w-6 h-6 rounded-full bg-amber-500/20 border border-amber-500/40 text-amber-300 text-xs font-extrabold flex items-center justify-center">1</span>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Cek Nomor Anggota IPPTI Lama</h3>
                        </div>

                        <div>
                            <label for="claim_sk_number" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                Nomor Anggota IPPTI <span class="text-rose-400">*</span>
                            </label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input
                                    id="claim_sk_number"
                                    name="sk_number"
                                    type="text"
                                    value="{{ $isClaimMode ? old('sk_number') : '' }}"
                                    required
                                    class="appearance-none block flex-1 px-3.5 py-2.5 border border-slate-700 rounded-xl bg-slate-950/80 placeholder-slate-500 text-white focus:outline-none focus:ring-2 focus:ring-amber-500/40 focus:border-amber-400 text-sm font-bold transition-all duration-200 font-mono"
                                    placeholder="Masukkan Nomor Anggota IPPTI Anda (contoh: 25004)"
                                />
                                <button
                                    type="button"
                                    onclick="checkClaimMember()"
                                    id="btn-claim-check"
                                    class="px-4 py-2.5 bg-amber-500 hover:bg-amber-400 text-slate-950 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer flex-shrink-0 shadow-sm"
                                >
                                    <i data-lucide="search" class="w-4 h-4"></i>
                                    <span id="btn-claim-check-text">Cek & Muat Data Lama</span>
                                </button>
                            </div>
                        </div>

                        <!-- Pratinjau Data Anggota Lama (Muncul Otomatis) -->
                        <div id="claim-member-card" class="hidden rounded-2xl bg-slate-950/90 border-2 border-emerald-500/40 p-4 space-y-3 text-left">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-800">
                                <div class="flex items-center gap-2 text-emerald-400">
                                    <i data-lucide="check-circle-2" class="w-4.5 h-4.5"></i>
                                    <span class="text-xs font-extrabold uppercase tracking-wider">Data Anggota Lama Ditemukan</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 text-[10px] font-extrabold uppercase">
                                    Biaya Klaim: Rp 0 (Gratis)
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-2.5 sm:col-span-2">
                                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Nama Lengkap (Data Lama)</p>
                                    <p id="claim-preview-name" class="text-sm font-extrabold text-white mt-0.5">-</p>
                                </div>
                                <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-2.5">
                                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Nomor Anggota IPPTI</p>
                                    <p id="claim-preview-sk" class="font-mono font-bold text-emerald-400 mt-0.5">-</p>
                                </div>
                                <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-2.5">
                                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Masa Aktif / Expired</p>
                                    <p id="claim-preview-expired" class="font-bold text-amber-300 mt-0.5">-</p>
                                </div>
                                <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-2.5">
                                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">No. SK Kemenkum RI</p>
                                    <p id="claim-preview-nosk" class="font-mono text-slate-200 font-semibold mt-0.5">-</p>
                                </div>
                                <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-2.5">
                                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Tanggal SK Kemenkum RI</p>
                                    <p id="claim-preview-tglsk" class="text-slate-200 font-semibold mt-0.5">-</p>
                                </div>
                                <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-2.5 sm:col-span-2">
                                    <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Pasangan / Arah Bahasa Tersumpah</p>
                                    <p id="claim-preview-lang" class="text-slate-200 font-semibold mt-0.5">-</p>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400 leading-relaxed">
                                <i data-lucide="info" class="w-3.5 h-3.5 inline text-emerald-400 mr-1"></i>
                                Data profil lama di atas akan tetap dipertahankan. Silakan masukkan <strong class="text-white">Email aktif</strong> dan <strong class="text-white">Password</strong> di bawah ini untuk mengaktifkan akses login Anda.
                            </p>
                        </div>
                    </div>

                    <!-- Langkah 2: Email & Password Klaim -->
                    <div class="space-y-4 pt-1">
                        <div class="flex items-center gap-2 border-b border-slate-800 pb-2">
                            <span class="w-6 h-6 rounded-full bg-amber-500/20 border border-amber-500/40 text-amber-300 text-xs font-extrabold flex items-center justify-center">2</span>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Email Aktif & Password Akun</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label for="claim_email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Alamat Email Aktif (Untuk Login) <span class="text-rose-400">*</span>
                                </label>
                                <input
                                    id="claim_email"
                                    name="email"
                                    type="email"
                                    value="{{ $isClaimMode ? old('email') : '' }}"
                                    required
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="nama.penerjemah@email.com"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label for="claim_whatsapp" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Nomor WhatsApp / HP Aktif <span class="text-slate-500 font-normal normal-case">(Opsional / perbarui jika berubah)</span>
                                </label>
                                <input
                                    id="claim_whatsapp"
                                    name="whatsapp"
                                    type="text"
                                    value="{{ $isClaimMode ? old('whatsapp') : '' }}"
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="Contoh: 081234567890"
                                />
                            </div>

                            <div>
                                <label for="claim_password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Buat Password Baru <span class="text-rose-400">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        id="claim_password"
                                        name="password"
                                        type="password"
                                        required
                                        minlength="6"
                                        class="appearance-none block w-full pl-3.5 pr-10 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                        placeholder="Minimal 6 karakter"
                                    />
                                    <button
                                        type="button"
                                        onclick="togglePasswordVisibility('claim_password')"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-200 cursor-pointer transition-colors duration-200"
                                        tabindex="-1"
                                    >
                                        <i data-lucide="eye" id="claim_password-eye-icon" class="w-4.5 h-4.5"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="claim_password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Konfirmasi Password <span class="text-rose-400">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        id="claim_password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        required
                                        minlength="6"
                                        class="appearance-none block w-full pl-3.5 pr-10 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                        placeholder="Ulangi password"
                                    />
                                    <button
                                        type="button"
                                        onclick="togglePasswordVisibility('claim_password_confirmation')"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-200 cursor-pointer transition-colors duration-200"
                                        tabindex="-1"
                                    >
                                        <i data-lucide="eye" id="claim_password_confirmation-eye-icon" class="w-4.5 h-4.5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="bg-blue-500/10 border border-blue-500/20 rounded-xl p-3 text-[11px] text-blue-200 flex items-center gap-2.5">
                            <i data-lucide="shield-alert" class="w-4 h-4 text-blue-400 flex-shrink-0"></i>
                            <span>Setelah masuk ke Dashboard, seluruh anggota <strong>wajib mengaktifkan 2FA Google Authenticator</strong> demi keamanan akun penerjemah.</span>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg text-sm font-extrabold text-slate-950 bg-amber-400 hover:bg-amber-300 active:scale-[0.99] transition-all duration-200 items-center gap-2 cursor-pointer"
                        >
                            <i data-lucide="badge-check" class="w-4.5 h-4.5"></i>
                            <span>Aktifkan & Klaim Akun Anggota Lama (Biaya Rp 0)</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- ========================================================== -->
            <!-- PANEL 2: PENDAFTARAN ANGGOTA BARU (BIAYA Rp 850.000)       -->
            <!-- ========================================================== -->
            <div id="panel-new" class="space-y-6 {{ $isClaimMode ? 'hidden' : '' }}">
                <!-- Alur Verifikasi Info Banner -->
                <div class="bg-blue-500/10 border border-blue-500/25 rounded-2xl p-4 flex items-start gap-3 text-left">
                    <div class="p-2 bg-blue-500/20 text-blue-400 rounded-xl flex-shrink-0 mt-0.5">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </div>
                    <div class="text-xs text-slate-300 space-y-1.5 leading-relaxed flex-1">
                        <p class="font-bold text-white text-sm">Mekanisme Pendaftaran & Pembayaran Anggota Baru IPPTI</p>
                        <p>
                            1. Isi formulir pendaftaran di bawah ini lengkap dengan <strong class="text-white">Email aktif</strong> dan data SK Menteri Hukum RI yang valid.<br>
                            2. Setelah klik tombol daftar, Anda akan <strong class="text-emerald-400">langsung diarahkan ke halaman pembayaran via Payment Gateway</strong>.<br>
                            3. Fitur <strong class="text-amber-300">Input Data Dokumen & QR Verifikasi</strong> otomatis aktif setelah pembayaran selesai & diverifikasi Admin IPPTI (Masa aktif <strong>{{ $durationYears }} Tahun</strong>).
                        </p>
                        <div class="flex flex-wrap gap-2.5 pt-1 text-[11px]">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-950/70 border border-slate-800 text-emerald-400 font-bold">
                                Biaya Pendaftaran Baru: Rp {{ number_format($regFeeAmount, 0, ',', '.') }}
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-950/70 border border-slate-800 text-blue-400 font-bold">
                                Perpanjangan Tahunan: Rp {{ number_format($renewFeeAmount, 0, ',', '.') }} / Tahun
                            </span>
                        </div>
                        <p class="text-[11px] text-amber-300 pt-1">
                            Sudah terdaftar sebagai anggota lama IPPTI?
                            <button type="button" onclick="switchRegistrationMode('claim')" class="underline font-extrabold hover:text-amber-200 cursor-pointer">
                                Klik tombol Klaim Anggota Lama (Biaya Rp 0 / Gratis)
                            </button>
                        </p>
                    </div>
                </div>

                <div id="js-error" class="hidden bg-rose-500/10 border border-rose-500/20 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed"></div>

                <form id="form-register" class="space-y-6" action="/register" method="POST" enctype="multipart/form-data" onsubmit="return validateNewForm()">
                    @csrf
                    <input type="hidden" name="registration_mode" value="new" />

                    <!-- ========================================== -->
                    <!-- BAGIAN 1: DATA PRIBADI, EMAIL & KONTAK     -->
                    <!-- ========================================== -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 border-b border-slate-800 pb-2.5">
                            <span class="w-6 h-6 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 text-xs font-extrabold flex items-center justify-center">1</span>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Data Pribadi, Email & Kontak</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="sm:col-span-2">
                                <label for="name" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Nama Lengkap & Gelar (Penerjemah Tersumpah) <span class="text-rose-400">*</span>
                                </label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('name') : '' }}"
                                    required
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="Contoh: Dr. Budi Santoso, S.S., M.Hum."
                                />
                            </div>

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Alamat Email Aktif (Untuk Login) <span class="text-rose-400">*</span>
                                </label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ !$isClaimMode ? old('email') : '' }}"
                                    required
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-emerald-500/35 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="penerjemah@example.com"
                                />
                            </div>

                            <div>
                                <label for="whatsapp" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Nomor WhatsApp / HP Aktif <span class="text-rose-400">*</span>
                                </label>
                                <input
                                    id="whatsapp"
                                    name="whatsapp"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('whatsapp') : '' }}"
                                    required
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="Contoh: 081234567890"
                                />
                            </div>

                            <div>
                                <label for="nik" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    NIK / Nomor KTP
                                </label>
                                <input
                                    id="nik"
                                    name="nik"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('nik') : '' }}"
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200 font-mono"
                                    placeholder="16 digit NIK KTP"
                                />
                            </div>

                            <div>
                                <label for="city" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Kota / Provinsi Domisili
                                </label>
                                <input
                                    id="city"
                                    name="city"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('city') : '' }}"
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="Contoh: DKI Jakarta"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <label for="address" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Alamat Kantor / Domisili
                                </label>
                                <input
                                    id="address"
                                    name="address"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('address') : '' }}"
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="Alamat lengkap penerjemah"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- BAGIAN 2: SERTIFIKASI SK KEMENKUM RI       -->
                    <!-- ========================================== -->
                    <div class="space-y-4 pt-2">
                        <div class="flex items-center gap-2 border-b border-slate-800 pb-2.5">
                            <span class="w-6 h-6 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 text-xs font-extrabold flex items-center justify-center">2</span>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Data SK Penerjemah Tersumpah (Kemenkum RI)</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="no_sk_kemenkum" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Nomor SK Menteri Hukum RI <span class="text-rose-400">*</span>
                                </label>
                                <input
                                    id="no_sk_kemenkum"
                                    name="no_sk_kemenkum"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('no_sk_kemenkum') : '' }}"
                                    required
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200 font-mono"
                                    placeholder="Contoh: AHU-55.AH.03.07.2022"
                                />
                            </div>

                            <div>
                                <label for="tgl_sk" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Tanggal SK Menteri Hukum RI <span class="text-rose-400">*</span>
                                </label>
                                <input
                                    id="tgl_sk"
                                    name="tgl_sk"
                                    type="text"
                                    value="{{ !$isClaimMode ? old('tgl_sk') : '' }}"
                                    required
                                    class="appearance-none block w-full px-3.5 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                    placeholder="Contoh: 5 Oktober 2022"
                                />
                            </div>

                            @php
                                $oldRegLangs = !$isClaimMode ? old('language_services', []) : [];
                                if (is_string($oldRegLangs)) {
                                    $oldRegLangs = \App\Models\LanguageDirection::matchFromString($oldRegLangs);
                                }
                                if (!is_array($oldRegLangs)) {
                                    $oldRegLangs = [];
                                }
                            @endphp
                            <div class="sm:col-span-2 space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">
                                        Pasangan / Arah Bahasa Tersumpah (Pilihan Baku IPPTI) <span class="text-rose-400">*</span>
                                    </label>
                                    <span id="reg-lang-count" class="text-[11px] font-bold text-emerald-400">
                                        {{ count($oldRegLangs) }} dipilih
                                    </span>
                                </div>

                                @if(isset($languageDirections) && count($languageDirections) > 0)
                                    <div class="relative">
                                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                        <input
                                            type="text"
                                            id="reg-lang-filter"
                                            oninput="filterRegLangOptions(this.value)"
                                            placeholder="Filter daftar arah bahasa (misal: Inggris, Mandarin, Arab)..."
                                            class="w-full pl-8 pr-3 py-2 border border-slate-800 rounded-xl bg-slate-950/70 placeholder-slate-600 text-slate-200 text-xs focus:outline-none focus:border-emerald-500 transition"
                                        />
                                    </div>

                                    <div id="reg-lang-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto p-3 border border-slate-800 rounded-xl bg-slate-950/60">
                                        @foreach($languageDirections as $dir)
                                            @php $isChecked = in_array($dir->name, $oldRegLangs, true); @endphp
                                            <label
                                                data-lang-label="{{ strtolower($dir->name) }}"
                                                class="reg-lang-item flex items-center gap-2.5 px-3 py-2 rounded-lg border cursor-pointer transition select-none {{ $isChecked ? 'border-emerald-500 bg-emerald-500/15 text-emerald-200' : 'border-slate-800 bg-slate-900/70 text-slate-300 hover:border-slate-700 hover:text-white' }}"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="language_services[]"
                                                    value="{{ $dir->name }}"
                                                    onchange="updateRegLangSummary()"
                                                    {{ $isChecked ? 'checked' : '' }}
                                                    class="w-4 h-4 rounded accent-emerald-500 cursor-pointer flex-shrink-0"
                                                />
                                                <span class="text-xs font-semibold leading-tight">{{ $dir->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <div id="reg-lang-preview" class="text-[11px] text-slate-400 bg-slate-950/50 border border-slate-800/80 rounded-lg px-3 py-2">
                                        <span class="font-bold text-slate-300">Terpilih sesuai SK:</span>
                                        <span id="reg-lang-preview-text" class="text-emerald-300 font-semibold">
                                            {{ count($oldRegLangs) > 0 ? implode(', ', $oldRegLangs) : 'Belum ada arah bahasa yang dipilih' }}
                                        </span>
                                    </div>
                                @else
                                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs font-semibold">
                                        Daftar Master Data Arah Bahasa belum tersedia. Silakan hubungi Pengurus Admin IPPTI.
                                    </div>
                                @endif
                                <p class="text-[10px] text-slate-500">
                                    Centang <strong>hanya</strong> arah bahasa yang tercantum pada SK Menteri Hukum RI Anda (pilihan baku ditetapkan oleh Admin di Master Data: Arah Bahasa).
                                </p>
                            </div>

                            <div>
                                <label for="profile_picture" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Pasfoto Resmi Penerjemah (JPG/PNG)
                                </label>
                                <input
                                    id="profile_picture"
                                    name="profile_picture"
                                    type="file"
                                    accept="image/jpeg,image/png,image/jpg,image/webp"
                                    class="block w-full text-xs text-slate-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-800 file:text-emerald-400 hover:file:bg-slate-700 border border-slate-800 rounded-xl bg-slate-950/60 p-1.5 cursor-pointer"
                                />
                                <p class="text-[10px] text-slate-500 mt-1">Ditampilkan pada Kartu Resmi Verifikasi Penerjemah (Maks 2MB).</p>
                            </div>

                            <div>
                                <label for="sk_document" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Unggah Salinan SK Kemenkum RI (PDF/JPG)
                                </label>
                                <input
                                    id="sk_document"
                                    name="sk_document"
                                    type="file"
                                    accept=".pdf,image/jpeg,image/png,image/jpg,image/webp"
                                    class="block w-full text-xs text-slate-400 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-800 file:text-amber-400 hover:file:bg-slate-700 border border-slate-800 rounded-xl bg-slate-950/60 p-1.5 cursor-pointer"
                                />
                                <p class="text-[10px] text-slate-500 mt-1">Dokumen pendukung verifikasi keanggotaan oleh Admin (Maks 5MB).</p>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- BAGIAN 3: PASSWORD KEAMANAN AKUN           -->
                    <!-- ========================================== -->
                    <div class="space-y-4 pt-2">
                        <div class="flex items-center gap-2 border-b border-slate-800 pb-2.5">
                            <span class="w-6 h-6 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 text-xs font-extrabold flex items-center justify-center">3</span>
                            <h3 class="text-sm font-bold text-white uppercase tracking-wider">Password Login Sistem DocVerify IPPTI</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Password Akun <span class="text-rose-400">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        required
                                        minlength="6"
                                        class="appearance-none block w-full pl-3.5 pr-10 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                        placeholder="Minimal 6 karakter"
                                    />
                                    <button
                                        type="button"
                                        onclick="togglePasswordVisibility('password')"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-200 cursor-pointer transition-colors duration-200"
                                        tabindex="-1"
                                    >
                                        <i data-lucide="eye" id="password-eye-icon" class="w-4.5 h-4.5"></i>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">
                                    Konfirmasi Password <span class="text-rose-400">*</span>
                                </label>
                                <div class="relative">
                                    <input
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        required
                                        minlength="6"
                                        class="appearance-none block w-full pl-3.5 pr-10 py-2.5 border border-slate-800 rounded-xl bg-slate-950/60 placeholder-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 text-sm font-semibold transition-all duration-200"
                                        placeholder="Ulangi password"
                                    />
                                    <button
                                        type="button"
                                        onclick="togglePasswordVisibility('password_confirmation')"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-200 cursor-pointer transition-colors duration-200"
                                        tabindex="-1"
                                    >
                                        <i data-lucide="eye" id="password_confirmation-eye-icon" class="w-4.5 h-4.5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="bg-blue-500/10 border border-blue-500/20 rounded-xl p-3 text-[11px] text-blue-200 flex items-center gap-2.5">
                            <i data-lucide="shield-alert" class="w-4 h-4 text-blue-400 flex-shrink-0"></i>
                            <span>Setelah akun terdaftar, seluruh anggota <strong>wajib mengaktifkan 2FA Google Authenticator</strong> melalui menu Profil.</span>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            id="submit-btn"
                            class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-500 active:scale-[0.99] transition-all duration-200 items-center gap-2 cursor-pointer"
                        >
                            <i data-lucide="credit-card" class="w-4 h-4"></i>
                            <span id="submit-text">Daftar & Lanjut Pembayaran (Rp {{ number_format($regFeeAmount, 0, ',', '.') }})</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <footer class="mt-8 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} IPPTI (Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia). Seluruh Hak Cipta Dilindungi.
        </footer>
    </div>

    <script>
        lucide.createIcons();

        function switchRegistrationMode(mode) {
            const panelNew = document.getElementById('panel-new');
            const panelClaim = document.getElementById('panel-claim');
            const tabNew = document.getElementById('tab-btn-new');
            const tabClaim = document.getElementById('tab-btn-claim');
            const heading = document.getElementById('page-heading');

            if (mode === 'claim') {
                panelNew.classList.add('hidden');
                panelClaim.classList.remove('hidden');
                heading.innerText = 'Klaim Akun Anggota Lama IPPTI';

                tabClaim.className = 'flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl text-left transition-all cursor-pointer bg-amber-500 text-slate-950 shadow-lg shadow-amber-950/40';
                tabNew.className = 'flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl text-left transition-all cursor-pointer text-slate-400 hover:text-white hover:bg-slate-800/70';

                const subClaim = tabClaim.querySelector('div > div:last-child');
                if (subClaim) subClaim.className = 'text-[10px] font-bold mt-0.5 text-slate-900';

                const url = new URL(window.location.href);
                url.searchParams.set('mode', 'claim');
                window.history.replaceState({}, '', url.toString());
            } else {
                panelClaim.classList.add('hidden');
                panelNew.classList.remove('hidden');
                heading.innerText = 'Pendaftaran Anggota Baru IPPTI';

                tabNew.className = 'flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl text-left transition-all cursor-pointer bg-emerald-600 text-white shadow-lg shadow-emerald-950/40';
                tabClaim.className = 'flex items-center justify-center gap-2.5 px-4 py-3 rounded-xl text-left transition-all cursor-pointer text-slate-300 hover:text-white bg-slate-900/60 hover:bg-slate-800/80 border border-amber-500/30';

                const subClaim = tabClaim.querySelector('div > div:last-child');
                if (subClaim) subClaim.className = 'text-[10px] font-bold mt-0.5 text-amber-300';

                const url = new URL(window.location.href);
                url.searchParams.delete('mode');
                window.history.replaceState({}, '', url.toString());
            }
            lucide.createIcons();
        }

        function togglePasswordVisibility(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(inputId + '-eye-icon');
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }

        async function checkClaimMember() {
            const memberNo = document.getElementById('claim_sk_number').value.trim();
            const btnText = document.getElementById('btn-claim-check-text');
            const btn = document.getElementById('btn-claim-check');
            const errorDiv = document.getElementById('claim-js-error');
            const card = document.getElementById('claim-member-card');

            if (!memberNo) {
                errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                errorDiv.innerText = 'Masukkan Nomor Anggota IPPTI Anda terlebih dahulu untuk memuat data lama.';
                errorDiv.classList.remove('hidden');
                card.classList.add('hidden');
                return;
            }

            btn.setAttribute('disabled', 'disabled');
            btnText.innerText = 'Memeriksa...';
            errorDiv.classList.add('hidden');
            card.classList.add('hidden');

            try {
                const response = await fetch('/api/check-member/' + encodeURIComponent(memberNo));
                const data = await response.json();

                if (data.already_registered) {
                    errorDiv.innerHTML =
                        '<div class="space-y-2 py-1">' +
                            '<p class="text-sm font-bold text-amber-200">Nomor Anggota ini sudah diaktifkan, silakan Login</p>' +
                            '<p class="text-slate-400 text-xs">Akun anggota IPPTI ini sudah memiliki email & password aktif di DocVerify IPPTI.</p>' +
                            '<div class="pt-1">' +
                                '<a href="/login" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold text-xs transition shadow-sm">' +
                                    '<i data-lucide="log-in" class="w-3.5 h-3.5"></i>' +
                                    '<span>Masuk ke Akun (Login)</span>' +
                                '</a>' +
                            '</div>' +
                        '</div>';
                    errorDiv.className = 'bg-amber-500/10 border border-amber-500/30 text-amber-300 p-4 rounded-xl text-xs text-center font-semibold leading-relaxed';
                    errorDiv.classList.remove('hidden');
                    lucide.createIcons();
                    return;
                }

                if (data.success && data.translator) {
                    const t = data.translator;
                    document.getElementById('claim-preview-name').innerText = t.name || '-';
                    document.getElementById('claim-preview-sk').innerText = t.sk_number || memberNo;
                    document.getElementById('claim-preview-expired').innerText = t.expired_at || 'Mengikuti Data Lama / Revisi Admin';
                    document.getElementById('claim-preview-nosk').innerText = t.no_sk_kemenkum || t.sk_lengkap || '-';
                    document.getElementById('claim-preview-tglsk').innerText = t.tgl_sk || '-';
                    document.getElementById('claim-preview-lang').innerText = t.language_services || '-';

                    const waInput = document.getElementById('claim_whatsapp');
                    if (t.whatsapp && !waInput.value.trim()) {
                        waInput.value = t.whatsapp;
                    }

                    card.classList.remove('hidden');
                    lucide.createIcons();
                } else {
                    errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                    errorDiv.innerText = data.error || 'Nomor Anggota IPPTI tidak ditemukan pada database anggota lama. Pastikan nomor anggota sudah benar atau gunakan formulir Daftar Anggota Baru.';
                    errorDiv.classList.remove('hidden');
                }
            } catch (err) {
                errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                errorDiv.innerText = 'Gagal menghubungi server untuk memeriksa nomor anggota. Silakan coba lagi.';
                errorDiv.classList.remove('hidden');
            } finally {
                btn.removeAttribute('disabled');
                btnText.innerText = 'Cek & Muat Data Lama';
            }
        }

        function validateClaimForm() {
            const sk = document.getElementById('claim_sk_number').value.trim();
            const email = document.getElementById('claim_email').value.trim();
            const pass = document.getElementById('claim_password').value;
            const confirmPass = document.getElementById('claim_password_confirmation').value;
            const errorDiv = document.getElementById('claim-js-error');

            if (!sk) {
                errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                errorDiv.innerText = 'Nomor Anggota IPPTI wajib diisi untuk klaim anggota lama.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            if (!email) {
                errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                errorDiv.innerText = 'Alamat email aktif wajib diisi.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            if (pass.length < 6) {
                errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                errorDiv.innerText = 'Password minimal 6 karakter.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            if (pass !== confirmPass) {
                errorDiv.className = 'bg-rose-500/10 border border-rose-500/25 text-rose-400 p-3.5 rounded-xl text-xs text-center font-semibold leading-relaxed';
                errorDiv.innerText = 'Password dan konfirmasi password tidak sama.';
                errorDiv.classList.remove('hidden');
                return false;
            }

            errorDiv.classList.add('hidden');
            return true;
        }

        function filterRegLangOptions(keyword) {
            const q = (keyword || '').trim().toLowerCase();
            document.querySelectorAll('#reg-lang-grid .reg-lang-item').forEach(el => {
                const lbl = el.getAttribute('data-lang-label') || '';
                el.style.display = (!q || lbl.includes(q)) ? '' : 'none';
            });
        }

        function updateRegLangSummary() {
            const checked = [];
            document.querySelectorAll('#reg-lang-grid .reg-lang-item').forEach(el => {
                const cb = el.querySelector('input[type="checkbox"]');
                if (cb && cb.checked) {
                    checked.push(cb.value);
                    el.className = 'reg-lang-item flex items-center gap-2.5 px-3 py-2 rounded-lg border cursor-pointer transition select-none border-emerald-500 bg-emerald-500/15 text-emerald-200';
                } else {
                    el.className = 'reg-lang-item flex items-center gap-2.5 px-3 py-2 rounded-lg border cursor-pointer transition select-none border-slate-800 bg-slate-900/70 text-slate-300 hover:border-slate-700 hover:text-white';
                }
            });
            const countEl = document.getElementById('reg-lang-count');
            const previewEl = document.getElementById('reg-lang-preview-text');
            if (countEl) countEl.innerText = checked.length + ' dipilih';
            if (previewEl) previewEl.innerText = checked.length > 0 ? checked.join(', ') : 'Belum ada arah bahasa yang dipilih';
        }

        function validateNewForm() {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const pass = document.getElementById('password').value;
            const confirmPass = document.getElementById('password_confirmation').value;
            const checkedLangs = document.querySelectorAll('#form-register input[name="language_services[]"]:checked');
            const errorDiv = document.getElementById('js-error');

            if (!name) {
                errorDiv.innerText = 'Nama lengkap & gelar tidak boleh kosong.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            if (!email) {
                errorDiv.innerText = 'Alamat email aktif wajib diisi.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            if (!checkedLangs || checkedLangs.length === 0) {
                errorDiv.innerText = 'Pilih minimal 1 Pasangan / Arah Bahasa Tersumpah dari daftar baku sesuai SK.';
                errorDiv.classList.remove('hidden');
                errorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
            if (pass.length < 6) {
                errorDiv.innerText = 'Password minimal terdiri dari 6 karakter.';
                errorDiv.classList.remove('hidden');
                return false;
            }
            if (pass !== confirmPass) {
                errorDiv.innerText = 'Password dan konfirmasi password tidak sama.';
                errorDiv.classList.remove('hidden');
                return false;
            }

            errorDiv.classList.add('hidden');
            return true;
        }

        // Auto-load old member details if claim_sk_number is prefilled on reload
        document.addEventListener('DOMContentLoaded', function() {
            const claimSkInput = document.getElementById('claim_sk_number');
            if (claimSkInput) {
                claimSkInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        checkClaimMember();
                    }
                });
                if (claimSkInput.value.trim() !== '') {
                    checkClaimMember();
                }
            }
        });
    </script>
</body>
</html>
