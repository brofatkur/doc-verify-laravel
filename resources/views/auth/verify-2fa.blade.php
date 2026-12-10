<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DocVerify IPPTI - Verifikasi Keamanan 2FA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
    <div class="sm:mx-auto sm:w-full sm:max-w-md z-10 text-center">
        <div class="flex justify-center items-center gap-3">
            <img src="/ippti-logo.jpg" alt="IPPTI Logo" class="h-10 w-auto rounded bg-white p-0.5 object-contain shadow-md" />
            <span class="text-2xl font-extrabold text-white tracking-tight">DocVerify IPPTI</span>
        </div>

        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-bold uppercase tracking-wider mt-5">
            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
            <span>Verifikasi Dua Langkah (2FA)</span>
        </div>

        <h2 id="verify-heading" class="mt-3 text-2xl font-extrabold text-white">
            Verifikasi Google Authenticator
        </h2>
        <p id="verify-desc" class="mt-2 text-xs sm:text-sm text-slate-400 leading-relaxed">
            Buka aplikasi <strong class="text-white">Google Authenticator</strong> / Authy di ponsel Anda dan masukkan 6-digit kode verifikasi untuk akun <strong class="text-emerald-400">{{ $maskedEmail ?? '' }}</strong>.
        </p>
    </div>

    <div class="mt-7 sm:mx-auto sm:w-full sm:max-w-md z-10">
        <div class="bg-slate-900/85 backdrop-blur-2xl py-8 px-6 shadow-2xl rounded-2xl border border-slate-800/80 sm:px-10 space-y-6">
            @if(session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 p-3.5 rounded-xl text-xs font-bold text-center">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-500/10 border border-rose-500/30 text-rose-400 p-3.5 rounded-xl text-xs font-bold text-center">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="/login/2fa" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label id="code-label" for="code" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2 text-center">
                        Kode Google Authenticator (6 Digit)
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        maxlength="12"
                        required
                        autofocus
                        autocomplete="one-time-code"
                        placeholder="000000"
                        class="block w-full px-4 py-3.5 border border-slate-700 rounded-xl bg-slate-950/80 text-white text-center text-2xl font-black tracking-[0.4em] font-mono uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 transition"
                    />
                </div>

                <button
                    type="submit"
                    class="w-full flex justify-center items-center gap-2 py-3.5 px-4 rounded-xl shadow-lg text-sm font-extrabold text-white bg-emerald-600 hover:bg-emerald-500 transition cursor-pointer"
                >
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    <span>Verifikasi &amp; Masuk</span>
                </button>
            </form>

            <div class="pt-4 border-t border-slate-800 space-y-3 text-center text-xs">
                <button
                    type="button"
                    id="btn-toggle-recovery"
                    onclick="toggleRecoveryMode()"
                    class="text-amber-400 hover:text-amber-300 font-bold hover:underline cursor-pointer inline-flex items-center gap-1.5"
                >
                    <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                    <span id="toggle-recovery-text">HP hilang? Masuk menggunakan Kode Cadangan (Recovery Code)</span>
                </button>
                <div>
                    <a href="/login" class="text-slate-400 hover:text-slate-200 font-semibold hover:underline">
                        Kembali ke Login
                    </a>
                </div>
            </div>
        </div>

        <footer class="mt-8 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} IPPTI (Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia).
        </footer>
    </div>

    <script>
        lucide.createIcons();
        let isRecoveryMode = false;

        function toggleRecoveryMode() {
            isRecoveryMode = !isRecoveryMode;
            const input = document.getElementById('code');
            const label = document.getElementById('code-label');
            const heading = document.getElementById('verify-heading');
            const desc = document.getElementById('verify-desc');
            const toggleText = document.getElementById('toggle-recovery-text');

            input.value = '';
            if (isRecoveryMode) {
                heading.innerText = 'Masuk dengan Kode Cadangan';
                desc.innerHTML = 'Masukkan salah satu <strong class="text-amber-300">Kode Cadangan 2FA (8 karakter)</strong> yang pernah Anda unduh saat aktivasi Google Authenticator.';
                label.innerText = 'Kode Cadangan 2FA (Format: XXXX-XXXX)';
                input.setAttribute('inputmode', 'text');
                input.setAttribute('placeholder', 'ABCD-EF23');
                input.classList.remove('tracking-[0.4em]');
                input.classList.add('tracking-[0.2em]');
                toggleText.innerText = 'Kembali gunakan Kode 6-Digit Google Authenticator';
            } else {
                heading.innerText = 'Verifikasi Google Authenticator';
                desc.innerHTML = 'Buka aplikasi <strong class="text-white">Google Authenticator</strong> / Authy di ponsel Anda dan masukkan 6-digit kode verifikasi untuk akun <strong class="text-emerald-400">{{ $maskedEmail ?? '' }}</strong>.';
                label.innerText = 'Kode Google Authenticator (6 Digit)';
                input.setAttribute('inputmode', 'numeric');
                input.setAttribute('placeholder', '000000');
                input.classList.remove('tracking-[0.2em]');
                input.classList.add('tracking-[0.4em]');
                toggleText.innerText = 'HP hilang? Masuk menggunakan Kode Cadangan (Recovery Code)';
            }
            input.focus();
        }
    </script>
</body>
</html>
