@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pengaturan Profil & Layanan</h1>
            <p class="text-slate-500 text-sm mt-1">Lengkapi informasi profil penerjemah tersumpah Anda untuk kebutuhan publik.</p>
        </div>
        @if($user->role === 'TRANSLATOR')
            @if($user->isPro())
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-black bg-amber-100 text-amber-800 border border-amber-300 shadow-xs">
                    <i data-lucide="award" class="w-4 h-4 text-amber-600"></i> AKUN PRO
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    AKUN REGULER (TRIAL)
                </span>
            @endif
        @endif
    </div>

    @if($user->role === 'TRANSLATOR')
        @php
            $isVerifiedTranslator = $user->isVerifiedTranslator();
            $isMembershipExpired = $user->isMembershipExpired();
            $regDate = $user->effective_registered_at;
            $actDate = $user->effective_activated_at;
            $expDate = $user->effective_expired_at;
            $daysLeft = $user->daysUntilExpiry();
            $renFee = (float)\App\Models\Setting::get('member_renewal_fee', 700000);
        @endphp
        <!-- Kartu Informasi Masa Keanggotaan Member (Tanggal Daftar, Tanggal Aktivasi, & Tanggal Expired) -->
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1 text-xs">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-slate-100 text-slate-700 rounded-xl">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal Daftar</p>
                        <p class="font-extrabold text-slate-900 font-mono text-sm">{{ $regDate ? $regDate->translatedFormat('d M Y') : '-' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-blue-50 text-blue-600 rounded-xl">
                        <i data-lucide="user-check" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal Aktivasi</p>
                        <p class="font-extrabold text-slate-900 font-mono text-sm">{{ $actDate ? $actDate->translatedFormat('d M Y') : 'Menunggu Aktivasi' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="p-2.5 {{ $isMembershipExpired ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }} rounded-xl">
                        <i data-lucide="clock" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tanggal Expired (Tahunan)</p>
                        <p class="font-extrabold {{ $isMembershipExpired ? 'text-rose-600' : 'text-emerald-700' }} font-mono text-sm">
                            {{ $expDate ? $expDate->translatedFormat('d M Y') : '1 Tahun sejak Aktivasi' }}
                            @if($isVerifiedTranslator && $daysLeft !== null)
                                <span class="text-[11px] font-bold {{ $isMembershipExpired ? 'text-rose-600' : 'text-slate-500' }}">
                                    ({{ $isMembershipExpired ? 'Expired' : 'Sisa ' . $daysLeft . ' hari' }})
                                </span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>
            @if($isVerifiedTranslator)
                <button
                    type="button"
                    onclick="processMembershipPayment('renewal', this)"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold transition cursor-pointer flex-shrink-0 shadow-xs"
                    title="Bayar Perpanjangan Masa Aktif Keanggotaan +1 Tahun via Payment Gateway"
                >
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                    <span>Bayar Perpanjangan (Rp {{ number_format($renFee, 0, ',', '.') }})</span>
                </button>
            @endif
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <form action="/admin/profile" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf

            @if(session('success'))
                <div class="bg-emerald-50 border border-emerald-250 text-emerald-800 p-4 rounded-xl text-xs font-bold leading-snug">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl text-xs font-bold leading-snug">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Profile Picture Uploader -->
            <div class="flex flex-col sm:flex-row items-center gap-5 border-b border-slate-100 pb-6">
                <div class="relative w-20 h-20 rounded-full bg-slate-100 flex items-center justify-center border border-slate-200 shadow-inner overflow-hidden flex-shrink-0">
                    @if($user->profile_picture)
                        <img id="profile-preview" src="{{ $user->profile_picture }}" alt="Profile Photo" class="w-full h-full object-cover" />
                    @else
                        <div id="profile-icon" class="flex items-center justify-center">
                            <i data-lucide="user" class="w-10 h-10 text-slate-400"></i>
                        </div>
                        <img id="profile-preview" src="" alt="Profile Photo" class="w-full h-full object-cover hidden" />
                    @endif
                </div>
                
                <div class="space-y-2 text-center sm:text-left">
                    <label for="profile_picture" class="inline-flex items-center justify-center px-4 py-2 border border-slate-250 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 transition cursor-pointer shadow-sm">
                        Pilih Foto Profil
                    </label>
                    <input
                        type="file"
                        id="profile_picture"
                        name="profile_picture"
                        accept="image/*"
                        onchange="previewImage(this)"
                        class="hidden"
                    />
                    <p class="text-[10px] text-slate-400">Mendukung format PNG, JPG, atau WEBP (Maksimal 2MB).</p>
                </div>
            </div>

            <!-- Registry Information (Read-only for Security) -->
            <div class="space-y-4 bg-slate-50/60 p-4.5 rounded-2xl border border-slate-200/50">
                <div class="flex items-start gap-2.5 text-xs text-slate-500 mb-2 leading-relaxed">
                    <i data-lucide="info" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
                    <span>
                        <strong class="text-slate-800 font-bold">Informasi Akun & Kontak:</strong> Perubahan email atau WhatsApp akan mengirimkan notifikasi ke kontak lama Anda demi keamanan akun. Nomor Anggota IPPTI tidak dapat diubah secara mandiri.
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap</label>
                        @if($user->role === 'TRANSLATOR' && $user->isVerifiedTranslator())
                            <input
                                type="text"
                                disabled
                                value="{{ $user->name }}"
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-100 text-slate-500 text-sm font-semibold cursor-not-allowed outline-none"
                            />
                            <p class="text-[9px] text-rose-500 mt-1 font-semibold">Nama lengkap resmi yang sudah terverifikasi hanya dapat diubah oleh administrator IPPTI.</p>
                        @else
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                required
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                            />
                        @endif
                    </div>

                    <div>
                        <label for="email" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                        />
                    </div>

                    <div>
                        <label for="whatsapp" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor WhatsApp / HP</label>
                        <input
                            type="text"
                            id="whatsapp"
                            name="whatsapp"
                            value="{{ old('whatsapp', $user->whatsapp) }}"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                            placeholder="Contoh: 08123456789"
                        />
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nomor Anggota IPPTI / SK (Kunci)</label>
                        <input
                            type="text"
                            disabled
                            value="{{ $user->sk_number }}"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-100 text-slate-500 text-sm font-mono cursor-not-allowed"
                        />
                    </div>

                    @if($user->role === 'TRANSLATOR')
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nomor SK Menteri Hukum RI (Terkunci)</label>
                            <input
                                type="text"
                                disabled
                                value="{{ $user->effective_no_sk !== $user->sk_number ? $user->effective_no_sk : ($user->no_sk_kemenkum ?: '-') }}"
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-100 text-slate-600 text-sm font-semibold font-mono cursor-not-allowed"
                            />
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tanggal SK Menteri Hukum RI (Terkunci)</label>
                            <input
                                type="text"
                                disabled
                                value="{{ $user->effective_tgl_sk ?: '-' }}"
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-100 text-slate-600 text-sm font-semibold cursor-not-allowed"
                            />
                        </div>
                    @else
                        <div>
                            <label for="no_sk_kemenkum" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor SK Menteri Hukum Republik Indonesia</label>
                            <input
                                type="text"
                                id="no_sk_kemenkum"
                                name="no_sk_kemenkum"
                                value="{{ old('no_sk_kemenkum', $user->effective_no_sk !== $user->sk_number ? $user->effective_no_sk : $user->no_sk_kemenkum) }}"
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                                placeholder="Contoh: AHU-75.AH.03.07.2022"
                            />
                            <p class="text-[10px] text-slate-400 mt-1">Otomatis tersinkronisasi ke Kartu Verifikasi Penerjemah & seluruh E-Certificate Hasil Verifikasi Dokumen.</p>
                        </div>

                        <div>
                            <label for="tgl_sk" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal SK Menteri Hukum Republik Indonesia</label>
                            <input
                                type="text"
                                id="tgl_sk"
                                name="tgl_sk"
                                value="{{ old('tgl_sk', $user->effective_tgl_sk) }}"
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                                placeholder="Contoh: 5 Oktober 2022"
                            />
                        </div>
                    @endif

                    <div>
                        <label for="nik" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">NIK / Nomor KTP</label>
                        <input
                            type="text"
                            id="nik"
                            name="nik"
                            value="{{ old('nik', $user->nik) }}"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold font-mono outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                            placeholder="16 digit NIK"
                        />
                    </div>

                    <div>
                        <label for="city" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Kota / Provinsi Domisili</label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            value="{{ old('city', $user->city) }}"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                            placeholder="Contoh: DKI Jakarta"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <label for="address" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat Kantor / Domisili</label>
                        <input
                            type="text"
                            id="address"
                            name="address"
                            value="{{ old('address', $user->address) }}"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                            placeholder="Alamat lengkap penerjemah"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <label for="sk_document" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Salinan SK Menteri Hukum RI (PDF / JPG / PNG)</label>
                        @if($user->role === 'TRANSLATOR')
                            <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-xs text-slate-600">
                                    @if($user->sk_document_path)
                                        Berkas SK resmi Anda tersimpan di sistem. Untuk memperbarui file SK, Nomor SK, atau Arah Bahasa, gunakan formulir <strong>Pengajuan Perubahan Data SK</strong> di bawah.
                                    @else
                                        Belum ada file SK terunggah. Silakan unggah melalui formulir <strong>Pengajuan Perubahan Data SK</strong> di bawah.
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 flex-shrink-0">
                                    @if($user->sk_document_path)
                                        <a href="{{ $user->sk_document_path }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition">
                                            <i data-lucide="file-text" class="w-4 h-4"></i>
                                            <span>Lihat Berkas SK Saat Ini</span>
                                        </a>
                                    @endif
                                    <a href="#pengajuan-perubahan-sk" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-extrabold transition">
                                        <i data-lucide="file-up" class="w-4 h-4"></i>
                                        <span>Ajukan Perubahan SK &amp; Arah Bahasa</span>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <input
                                    type="file"
                                    id="sk_document"
                                    name="sk_document"
                                    accept=".pdf,image/jpeg,image/png,image/jpg,image/webp"
                                    class="flex-1 text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-200 rounded-xl bg-white p-1.5 cursor-pointer"
                                />
                                @if($user->sk_document_path)
                                    <a href="{{ $user->sk_document_path }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition flex-shrink-0">
                                        <i data-lucide="file-text" class="w-4 h-4"></i>
                                        <span>Lihat Berkas SK Saat Ini</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Custom Editable Fields -->
            <div class="space-y-5">
                @php
                    $profileLangOptions = isset($languageDirections) ? $languageDirections : \App\Models\LanguageDirection::orderBy('name', 'asc')->get();
                    $profileSelectedLangs = old('language_services');
                    if ($profileSelectedLangs === null) {
                        $profileSelectedLangs = isset($selectedLanguageDirections)
                            ? $selectedLanguageDirections
                            : \App\Models\LanguageDirection::matchFromString($user->language_services, $profileLangOptions->pluck('name')->all());
                    }
                    if (!is_array($profileSelectedLangs)) {
                        $profileSelectedLangs = \App\Models\LanguageDirection::matchFromString((string)$profileSelectedLangs, $profileLangOptions->pluck('name')->all());
                    }
                @endphp
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                            <i data-lucide="globe" class="w-4 h-4 text-emerald-600"></i>
                            <span>Layanan Pasangan Bahasa (Sesuai Master Data Arah Bahasa)</span>
                        </label>
                        @if(Auth::user()->role === 'ADMIN' || Auth::user()->role === 'SUPERADMIN')
                            <a href="/admin/language-directions" class="text-[11px] font-bold text-emerald-600 hover:text-emerald-700 hover:underline inline-flex items-center gap-1">
                                <i data-lucide="settings-2" class="w-3.5 h-3.5"></i>
                                <span>Kelola Master Arah Bahasa</span>
                            </a>
                        @endif
                    </div>

                    @if($user->role === 'TRANSLATOR')
                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                            @if(!empty($profileSelectedLangs))
                                <div class="flex flex-wrap gap-2">
                                    @foreach($profileSelectedLangs as $matchedLang)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>
                                            <span>{{ $matchedLang }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            @elseif(!empty($user->language_services))
                                <p class="text-sm font-semibold text-slate-700">{{ $user->language_services }}</p>
                            @else
                                <p class="text-xs font-semibold text-amber-700">Belum ada arah bahasa terdaftar. Silakan ajukan perubahan arah bahasa dengan mengunggah SK Kemenkum RI di formulir bawah.</p>
                            @endif
                        </div>
                        <p class="text-[10px] text-rose-500 mt-1.5 flex items-center gap-1 font-semibold">
                            <i data-lucide="shield-alert" class="w-3.5 h-3.5 flex-shrink-0"></i>
                            <span>Arah bahasa tidak dapat diedit langsung oleh penerjemah. Untuk perubahan/penambahan arah bahasa atau Nomor SK, ajukan persetujuan Admin pada bagian <a href="#pengajuan-perubahan-sk" class="underline font-extrabold text-amber-700">Pengajuan Perubahan Data SK &amp; Arah Bahasa</a> di bawah (wajib unggah dokumen SK Kemenkum RI terbaru).</span>
                        </p>
                    @else
                        <input type="hidden" name="language_services_submitted" value="1" />
                        @if($profileLangOptions->isNotEmpty())
                            <div class="space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="relative flex-1 max-w-xs">
                                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                        <input
                                            type="text"
                                            oninput="filterProfileLangOptions(this.value)"
                                            placeholder="Filter arah bahasa..."
                                            class="w-full pl-8 pr-3 py-1.5 border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-none focus:border-emerald-500"
                                        />
                                    </div>
                                    <span id="profile-lang-count" class="text-[11px] font-bold text-emerald-700">
                                        {{ count($profileSelectedLangs) }} arah bahasa dipilih
                                    </span>
                                </div>

                                <div id="profile-lang-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-56 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/70">
                                    @foreach($profileLangOptions as $dir)
                                        @php $isChecked = in_array($dir->name, $profileSelectedLangs, true); @endphp
                                        <label
                                            data-lang-label="{{ strtolower($dir->name) }}"
                                            class="profile-lang-item flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer transition select-none {{ $isChecked ? 'border-emerald-500 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:border-emerald-300' }}"
                                        >
                                            <input
                                                type="checkbox"
                                                name="language_services[]"
                                                value="{{ $dir->name }}"
                                                onchange="updateProfileLangSummary()"
                                                {{ $isChecked ? 'checked' : '' }}
                                                class="w-4 h-4 rounded accent-emerald-600 cursor-pointer flex-shrink-0"
                                            />
                                            <span class="text-xs font-semibold leading-tight">{{ $dir->name }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <p class="text-[11px] text-slate-500">
                                    <strong>Terpilih:</strong>
                                    <span id="profile-lang-preview-text" class="text-emerald-700 font-bold">
                                        {{ !empty($profileSelectedLangs) ? implode(', ', $profileSelectedLangs) : 'Belum ada arah bahasa dipilih' }}
                                    </span>
                                </p>
                            </div>
                        @else
                            <div class="p-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-xs font-semibold">
                                Belum ada data pada Master Data: Arah Bahasa. Silakan tambahkan terlebih dahulu melalui menu Master Data.
                            </div>
                        @endif
                    @endif
                </div>

                <div>
                    <label for="bio" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                        <i data-lucide="file-text" class="w-4 h-4 text-emerald-600"></i>
                        <span>Biografi Singkat / Deskripsi Profil</span>
                    </label>
                    <textarea
                        id="bio"
                        name="bio"
                        rows="4"
                        placeholder="Tuliskan pengalaman penerjemahan Anda, spesialisasi dokumen hukum/teknis, atau informasi kredensial tambahan..."
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition text-sm font-medium text-slate-800 placeholder-slate-400"
                    >{{ old('bio', $user->bio) }}</textarea>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="pt-6 flex justify-end border-t border-slate-100">
                <button
                    type="submit"
                    class="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-3 rounded-xl font-bold shadow-sm hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.98] transition-all duration-200 text-sm cursor-pointer"
                >
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>

    @if($user->role === 'TRANSLATOR')
        <!-- ========================================================== -->
        <!-- PENGAJUAN PERUBAHAN DATA SK KEMENKUM RI & ARAH BAHASA      -->
        <!-- ========================================================== -->
        @php
            $reqOldLangs = old('requested_language_services');
            if ($reqOldLangs === null) {
                $reqOldLangs = $profileSelectedLangs ?? [];
            }
            if (!is_array($reqOldLangs)) {
                $reqOldLangs = [];
            }
            $defaultReqNoSk = old('requested_no_sk_kemenkum', $user->effective_no_sk !== $user->sk_number ? $user->effective_no_sk : $user->no_sk_kemenkum);
            $defaultReqTglSk = old('requested_tgl_sk', $user->effective_tgl_sk);
        @endphp
        <div id="pengajuan-perubahan-sk" class="bg-white rounded-2xl shadow-sm border-2 border-amber-200 overflow-hidden scroll-mt-24">
            <div class="p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-amber-50 text-amber-600 rounded-xl border border-amber-200">
                            <i data-lucide="file-badge" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Pengajuan Perubahan Data SK Kemenkum RI &amp; Arah Bahasa</h2>
                            <p class="text-xs text-slate-500">Perubahan Nomor SK, Tanggal SK, atau Arah Bahasa wajib melampirkan <strong>dokumen SK Kemenkum RI terbaru</strong> dan menunggu persetujuan Pengurus Admin IPPTI.</p>
                        </div>
                    </div>
                    @if(isset($pendingChangeRequest) && $pendingChangeRequest)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-amber-100 text-amber-800 border border-amber-300 self-start sm:self-auto">
                            <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i>
                            <span>MENUNGGU PERSETUJUAN ADMIN</span>
                        </span>
                    @endif
                </div>

                @if(isset($pendingChangeRequest) && $pendingChangeRequest)
                    <!-- Status Pengajuan Pending -->
                    <div class="p-5 rounded-2xl bg-amber-50 border border-amber-300 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-extrabold text-amber-950">Pengajuan Anda Sedang Ditinjau oleh Admin IPPTI</p>
                                <p class="text-[11px] text-amber-800">Diajukan pada {{ $pendingChangeRequest->created_at->format('d/m/Y H:i') }} WIB. Data profil lama tetap berlaku hingga pengajuan disetujui.</p>
                            </div>
                            <form action="/admin/profile/sk-change-request/{{ $pendingChangeRequest->id }}/cancel" method="POST" onsubmit="return confirm('Batalkan pengajuan perubahan data SK & Arah Bahasa ini?')">
                                @csrf
                                <button type="submit" class="px-3.5 py-2 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold transition cursor-pointer">
                                    Batalkan Pengajuan
                                </button>
                            </form>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                            <div class="bg-white/90 border border-amber-200 rounded-xl p-3.5 space-y-1">
                                <p class="text-[10px] font-bold uppercase text-slate-400">Data Saat Ini</p>
                                <p><strong>No. SK:</strong> <span class="font-mono">{{ $pendingChangeRequest->old_no_sk_kemenkum ?: '-' }}</span></p>
                                <p><strong>Tgl SK:</strong> {{ $pendingChangeRequest->old_tgl_sk ?: '-' }}</p>
                                <p><strong>Arah Bahasa:</strong> {{ $pendingChangeRequest->old_language_services ?: '-' }}</p>
                            </div>
                            <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl p-3.5 space-y-1">
                                <p class="text-[10px] font-bold uppercase text-emerald-700">Perubahan yang Diajukan</p>
                                <p><strong>No. SK Baru:</strong> <span class="font-mono font-bold text-emerald-900">{{ $pendingChangeRequest->requested_no_sk_kemenkum ?: '-' }}</span></p>
                                <p><strong>Tgl SK Baru:</strong> <span class="font-bold text-emerald-900">{{ $pendingChangeRequest->requested_tgl_sk ?: '-' }}</span></p>
                                <p><strong>Arah Bahasa Baru:</strong> <span class="font-bold text-emerald-900">{{ $pendingChangeRequest->requested_language_services ?: '-' }}</span></p>
                                @if($pendingChangeRequest->sk_document_path)
                                    <div class="pt-1.5">
                                        <a href="{{ $pendingChangeRequest->sk_document_path }}" target="_blank" class="inline-flex items-center gap-1.5 text-blue-700 hover:underline font-bold">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                            <span>Lihat Dokumen SK Terlampir</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Form Pengajuan Perubahan Data SK & Arah Bahasa -->
                    <form action="/admin/profile/sk-change-request" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="requested_no_sk_kemenkum" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                    Nomor SK Menteri Hukum RI Terbaru <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="requested_no_sk_kemenkum"
                                    name="requested_no_sk_kemenkum"
                                    value="{{ $defaultReqNoSk }}"
                                    required
                                    placeholder="Contoh: AHU-14.AH.03.07 TAHUN 2026"
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold font-mono outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                                />
                            </div>

                            <div>
                                <label for="requested_tgl_sk" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                    Tanggal SK Menteri Hukum RI Terbaru <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="requested_tgl_sk"
                                    name="requested_tgl_sk"
                                    value="{{ $defaultReqTglSk }}"
                                    required
                                    placeholder="Contoh: 3 November 2026"
                                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                                />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider">
                                    Pilih Arah Bahasa Sesuai SK Terbaru (Master Data Baku) <span class="text-rose-500">*</span>
                                </label>
                                <span id="req-lang-count" class="text-[11px] font-bold text-emerald-700">{{ count($reqOldLangs) }} arah bahasa dipilih</span>
                            </div>

                            <div class="relative max-w-xs">
                                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                <input
                                    type="text"
                                    oninput="filterReqLangOptions(this.value)"
                                    placeholder="Filter arah bahasa..."
                                    class="w-full pl-8 pr-3 py-1.5 border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-none focus:border-amber-500"
                                />
                            </div>

                            <div id="req-lang-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-52 overflow-y-auto p-3 border border-slate-200 rounded-xl bg-slate-50/70">
                                @foreach($profileLangOptions as $dir)
                                    @php $isReqChecked = in_array($dir->name, $reqOldLangs, true); @endphp
                                    <label
                                        data-lang-label="{{ strtolower($dir->name) }}"
                                        class="req-lang-item flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer transition select-none {{ $isReqChecked ? 'border-emerald-500 bg-emerald-50 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:border-amber-300' }}"
                                    >
                                        <input
                                            type="checkbox"
                                            name="requested_language_services[]"
                                            value="{{ $dir->name }}"
                                            onchange="updateReqLangSummary()"
                                            {{ $isReqChecked ? 'checked' : '' }}
                                            class="w-4 h-4 rounded accent-emerald-600 cursor-pointer flex-shrink-0"
                                        />
                                        <span class="text-xs font-semibold leading-tight">{{ $dir->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-rose-50/60 border border-rose-200 space-y-2">
                            <label for="req_sk_document" class="block text-xs font-extrabold text-rose-900 uppercase tracking-wider">
                                Unggah Dokumen SK Kemenkum RI Terbaru (PDF / JPG / PNG, Maks 5MB) <span class="text-rose-600">* WAJIB</span>
                            </label>
                            <input
                                type="file"
                                id="req_sk_document"
                                name="sk_document"
                                required
                                accept=".pdf,image/jpeg,image/png,image/jpg,image/webp"
                                class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-600 file:text-white hover:file:bg-rose-700 border border-rose-200 rounded-xl bg-white p-1.5 cursor-pointer"
                            />
                            <p class="text-[11px] text-rose-800 leading-relaxed">
                                Wajib melampirkan salinan <strong>SK Menteri Hukum RI terbaru</strong> sebagai dasar verifikasi Admin IPPTI apabila Anda mengajukan perubahan Nomor SK maupun perubahan/penambahan Arah Bahasa.
                            </p>
                        </div>

                        <div>
                            <label for="req_notes" class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Catatan / Alasan Perubahan (Opsional)
                            </label>
                            <textarea
                                id="req_notes"
                                name="notes"
                                rows="2"
                                placeholder="Contoh: Penambahan SK arah bahasa Indonesia - Inggris Tahun 2026 / Perbaikan nomor SK sesuai SK resmi."
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-xs font-medium outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-slate-100">
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-xl font-extrabold text-xs shadow-sm transition cursor-pointer"
                            >
                                <i data-lucide="send" class="w-4 h-4"></i>
                                <span>Kirim Pengajuan Persetujuan ke Admin IPPTI</span>
                            </button>
                        </div>
                    </form>
                @endif

                @if(isset($recentChangeRequests) && $recentChangeRequests->where('status', '!=', 'pending')->isNotEmpty())
                    <div class="pt-4 border-t border-slate-100 space-y-2.5">
                        <p class="text-xs font-extrabold text-slate-600 uppercase tracking-wider">Riwayat Pengajuan Perubahan SK</p>
                        <div class="space-y-2">
                            @foreach($recentChangeRequests->where('status', '!=', 'pending') as $hist)
                                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                    <div class="space-y-0.5">
                                        <p class="font-bold text-slate-800">
                                            {{ $hist->requested_language_services ?: '-' }}
                                            <span class="font-mono text-[11px] text-slate-500">({{ $hist->requested_no_sk_kemenkum ?: '-' }})</span>
                                        </p>
                                        <p class="text-[11px] text-slate-500">
                                            Diajukan {{ $hist->created_at->format('d/m/Y H:i') }}
                                            @if($hist->admin_notes)
                                                &bull; <strong>Catatan Admin:</strong> {{ $hist->admin_notes }}
                                            @endif
                                        </p>
                                    </div>
                                    @if($hist->status === 'approved')
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-[10px] uppercase self-start sm:self-auto">Disetujui</span>
                                    @elseif($hist->status === 'rejected')
                                        <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 font-extrabold text-[10px] uppercase self-start sm:self-auto">Ditolak</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-slate-200 text-slate-600 font-extrabold text-[10px] uppercase self-start sm:self-auto">Dibatalkan</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- ========================================== -->
    <!-- KEAMANAN LOGIN & AUTENTIKASI 2 FAKTOR (2FA) -->
    <!-- ========================================== -->
    @php
        $current2faMethod = strtolower((string)($user->two_factor_method ?? 'none')) === 'totp' ? 'totp' : 'none';
        $autoOpen2fa = request()->boolean('setup_2fa') && !$user->hasTwoFactorEnabled();
        $display2faSelection = $autoOpen2fa ? 'totp' : $current2faMethod;
        $totpSecret = $user->two_factor_secret ?: \App\Support\TotpAuthenticator::generateSecret(16);
        $otpAuthUri = \App\Support\TotpAuthenticator::getOtpAuthUri($user->email, $totpSecret, 'DocVerify IPPTI');
        $newRecoveryCodes = session('new_2fa_recovery_codes', []);
        $hasNewRecoveryCodes = is_array($newRecoveryCodes) && count($newRecoveryCodes) > 0;
        $remainingRecoveryCount = $user->hasTwoFactorEnabled() ? $user->remainingRecoveryCodesCount() : 0;
        $recoveryMetaPayload = [
            'codes' => $hasNewRecoveryCodes ? array_values($newRecoveryCodes) : [],
            'name' => (string)$user->name,
            'email' => (string)$user->email,
            'sk_number' => (string)($user->sk_number ?: '-'),
            'generated_at' => now()->format('d/m/Y H:i') . ' WIB',
        ];
    @endphp
    <div id="security-2fa" class="bg-white rounded-2xl shadow-sm border-2 {{ !$user->hasTwoFactorEnabled() ? 'border-blue-400 ring-2 ring-blue-500/15' : 'border-slate-200' }} overflow-hidden scroll-mt-24">
        <div class="p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl border border-emerald-200">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Keamanan Login &amp; Autentikasi Dua Faktor (2FA)</h2>
                        <p class="text-xs text-slate-500"><strong>Wajib bagi seluruh member IPPTI:</strong> Lindungi akun Anda dengan verifikasi 2 langkah menggunakan aplikasi <strong>Google Authenticator</strong>.</p>
                    </div>
                </div>
                @if($user->hasTwoFactorEnabled())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 self-start sm:self-auto">
                        <i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>2FA AKTIF (GOOGLE AUTHENTICATOR)</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-700 border border-rose-300 self-start sm:self-auto">
                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                        <span>WAJIB DIAKTIFKAN</span>
                    </span>
                @endif
            </div>

            @if($hasNewRecoveryCodes)
                <!-- Inline Panel Kode Cadangan 2FA (Otomatis Tampil Saat Aktivasi / Buat Ulang) -->
                <div class="p-5 rounded-2xl bg-amber-50 border-2 border-amber-300 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="p-2.5 bg-amber-500 text-white rounded-xl flex-shrink-0 shadow-xs">
                                <i data-lucide="key-round" class="w-5 h-5"></i>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-sm font-extrabold text-amber-950">Kode Cadangan 2FA (Recovery Codes) — Segera Unduh &amp; Simpan!</h3>
                                <p class="text-xs text-amber-900 leading-relaxed">
                                    Gunakan salah satu kode di bawah ini untuk login apabila ponsel atau aplikasi <strong>Google Authenticator</strong> Anda hilang/terhapus. Setiap kode hanya dapat digunakan <strong>1 kali</strong> dan hanya ditampilkan sekarang.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach($newRecoveryCodes as $idx => $rc)
                            <div class="bg-white border border-amber-200 rounded-xl px-3 py-2.5 text-center shadow-2xs">
                                <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider">Kode #{{ $idx + 1 }}</span>
                                <span class="font-mono font-black text-sm text-slate-900 tracking-wider select-all">{{ $rc }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <button
                            type="button"
                            onclick="downloadRecoveryCodes()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition cursor-pointer"
                        >
                            <i data-lucide="download" class="w-4 h-4"></i>
                            <span>Download Kode Cadangan (.txt)</span>
                        </button>
                        <button
                            type="button"
                            onclick="copyRecoveryCodes(this)"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-amber-100 text-amber-950 border border-amber-300 rounded-xl text-xs font-bold transition cursor-pointer"
                        >
                            <i data-lucide="copy" class="w-4 h-4 text-amber-700"></i>
                            <span>Salin Semua Kode</span>
                        </button>
                        <button
                            type="button"
                            onclick="printRecoveryCodes()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition cursor-pointer"
                        >
                            <i data-lucide="printer" class="w-4 h-4 text-slate-500"></i>
                            <span>Cetak</span>
                        </button>
                    </div>
                </div>
            @endif

            <form action="/admin/profile/2fa" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="totp_secret" value="{{ $totpSecret }}" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <!-- Option 1: None -->
                    <label class="flex items-start gap-3 p-4 rounded-2xl border {{ $display2faSelection === 'none' ? 'border-slate-900 bg-slate-50' : 'border-slate-200 hover:bg-slate-50/60' }} cursor-pointer transition">
                        <input
                            type="radio"
                            name="two_factor_method"
                            value="none"
                            onchange="toggle2faMethodPanel(this.value)"
                            {{ $display2faSelection === 'none' ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 accent-slate-900"
                        />
                        <div class="text-xs space-y-1">
                            <p class="font-extrabold text-slate-900">Nonaktif (Standar)</p>
                            <p class="text-[11px] text-slate-500 leading-relaxed">Login hanya menggunakan Email &amp; Password tanpa kode tambahan.</p>
                        </div>
                    </label>

                    <!-- Option 2: Google Authenticator (TOTP) -->
                    <label class="flex items-start gap-3 p-4 rounded-2xl border {{ $display2faSelection === 'totp' ? 'border-blue-600 bg-blue-50/40' : 'border-slate-200 hover:bg-slate-50/60' }} cursor-pointer transition">
                        <input
                            type="radio"
                            name="two_factor_method"
                            value="totp"
                            onchange="toggle2faMethodPanel(this.value)"
                            {{ $display2faSelection === 'totp' ? 'checked' : '' }}
                            class="mt-1 w-4 h-4 accent-blue-600"
                        />
                        <div class="text-xs space-y-1">
                            <p class="font-extrabold text-blue-950">Aktifkan Google Authenticator (2FA)</p>
                            <p class="text-[11px] text-slate-600 leading-relaxed">Gunakan aplikasi Google Authenticator / Authy di HP Anda (kode 6-digit berganti tiap 30 detik).</p>
                        </div>
                    </label>
                </div>

                <!-- Google Authenticator Setup Box -->
                <div id="panel-totp-setup" class="{{ $display2faSelection === 'totp' ? '' : 'hidden' }} p-5 rounded-2xl bg-blue-50/50 border border-blue-200 space-y-4">
                    <div class="flex flex-col sm:flex-row items-center gap-5">
                        <div class="p-3 bg-white rounded-2xl border border-blue-200 shadow-xs flex-shrink-0">
                            <img
                                src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data={{ urlencode($otpAuthUri) }}"
                                alt="QR Code Google Authenticator"
                                class="w-36 h-36 object-contain rounded-lg"
                            />
                        </div>
                        <div class="space-y-2 text-xs flex-1">
                            <p class="font-extrabold text-blue-950 text-sm">Cara Aktivasi Google Authenticator:</p>
                            <ol class="list-decimal list-inside space-y-1 text-slate-700 leading-relaxed">
                                <li>Buka aplikasi <strong>Google Authenticator</strong> atau <strong>Authy</strong> di ponsel Anda.</li>
                                <li>Pilih menu <strong>+ (Scan a QR code)</strong> lalu arahkan kamera ke QR Code di samping.</li>
                                <li>Atau masukkan Secret Key manual: <code class="px-2 py-0.5 bg-white border border-blue-200 rounded font-mono font-black text-blue-900 select-all">{{ $totpSecret }}</code></li>
                                <li>Masukkan 6-digit angka yang muncul di aplikasi ke kolom verifikasi di bawah ini:</li>
                            </ol>
                            <div class="pt-1 max-w-xs">
                                <input
                                    type="text"
                                    name="totp_verify_code"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="6"
                                    placeholder="Masukkan 6-digit kode Authenticator"
                                    class="w-full px-3.5 py-2 border border-blue-300 rounded-xl bg-white text-slate-900 font-mono font-black text-sm tracking-widest outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button
                        type="submit"
                        class="flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-5 py-2.5 rounded-xl font-bold text-xs transition shadow-sm cursor-pointer"
                    >
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Simpan Pengaturan 2FA</span>
                    </button>
                </div>
            </form>

            @if($user->hasTwoFactorEnabled())
                <!-- Status & Regenerate Kode Cadangan 2FA -->
                <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/80 p-4 rounded-xl border border-slate-200/80">
                    <div class="flex items-start gap-2.5">
                        <i data-lucide="key-round" class="w-4.5 h-4.5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                        <div class="text-xs space-y-0.5">
                            <p class="font-extrabold text-slate-800">
                                Kode Cadangan 2FA (Recovery Codes):
                                <span class="{{ $remainingRecoveryCount > 0 ? 'text-emerald-700' : 'text-rose-600' }} font-mono">{{ $remainingRecoveryCount }} kode aktif tersisa</span>
                            </p>
                            <p class="text-[11px] text-slate-500">Gunakan kode cadangan saat login jika ponsel atau aplikasi Google Authenticator Anda hilang/tidak bisa diakses.</p>
                        </div>
                    </div>
                    <form action="/admin/profile/2fa/recovery-codes" method="POST" onsubmit="return confirm('Buat 8 kode cadangan 2FA baru? Kode cadangan lama yang belum dipakai akan otomatis dinonaktifkan.')" class="flex-shrink-0">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 rounded-xl text-xs font-extrabold transition cursor-pointer"
                        >
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-amber-700"></i>
                            <span>Buat Ulang &amp; Download Kode Cadangan</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if(Auth::user()->role === 'SUPERADMIN' || Auth::user()->role === 'ADMIN')
        <!-- Payment Gateway Configuration Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 space-y-6">
                <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                    <div class="p-2.5 bg-amber-50 text-amber-600 rounded-xl border border-amber-200">
                        <i data-lucide="credit-card" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Pengaturan Payment Gateway Online</h2>
                        <p class="text-xs text-slate-500">Konfigurasi Access Key & Secret Key Payment Gateway untuk menerima pembayaran Top-Up Poin penerjemah secara otomatis.</p>
                    </div>
                </div>

                <form action="/admin/settings/ipaymu" method="POST" class="space-y-4">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="ipaymu_va" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Access Key API (Xenith Pay)</label>
                            <input
                                type="text"
                                id="ipaymu_va"
                                name="ipaymu_va"
                                value="{{ old('ipaymu_va', \App\Models\Setting::get('xenith_access_key', env('XENITH_ACCESS_KEY', config('services.xenith.access_key')))) }}"
                                placeholder="ak-..."
                                class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition font-mono"
                            />
                        </div>

                        <div>
                            <label for="ipaymu_env" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Environment Mode</label>
                            <select
                                id="ipaymu_env"
                                name="ipaymu_env"
                                class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition"
                            >
                                <option value="sandbox" {{ old('ipaymu_env', \App\Models\Setting::get('xenith_env', env('XENITH_ENV', config('services.xenith.env', 'sandbox')))) === 'sandbox' ? 'selected' : '' }}>Sandbox (Pengujian / Testing)</option>
                                <option value="production" {{ old('ipaymu_env', \App\Models\Setting::get('xenith_env', env('XENITH_ENV', config('services.xenith.env', 'sandbox')))) === 'production' ? 'selected' : '' }}>Production (Live / Transaksi Nyata)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="ipaymu_api_key" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Secret Key API (Xenith Pay)</label>
                            <input
                                type="password"
                                id="ipaymu_api_key"
                                name="ipaymu_api_key"
                                value="{{ old('ipaymu_api_key', \App\Models\Setting::get('xenith_secret_key', env('XENITH_SECRET_KEY', config('services.xenith.secret_key')))) }}"
                                placeholder="sk-..."
                                class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition font-mono"
                            />
                        </div>

                        <div>
                            <label for="ipaymu_webhook_secret" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Webhook Signature Secret (Xenith)</label>
                            <input
                                type="password"
                                id="ipaymu_webhook_secret"
                                name="ipaymu_webhook_secret"
                                value="{{ old('ipaymu_webhook_secret', \App\Models\Setting::get('xenith_webhook_secret', env('XENITH_WEBHOOK_SECRET', config('services.xenith.webhook_secret')))) }}"
                                placeholder="Masukkan Webhook Signature Secret"
                                class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition font-mono"
                            />
                        </div>
                    </div>

                    <!-- Webhook & Callback URL Guide for Xenith Pay -->
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/80 space-y-2.5">
                        <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
                            <i data-lucide="link" class="w-4 h-4 text-emerald-600"></i>
                            <span>URL Webhook & Callback yang perlu diisi di Dashboard Xenith Pay:</span>
                        </div>
                        <div class="space-y-1.5 text-xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 bg-white p-2.5 rounded-lg border border-slate-200">
                                <span class="font-bold text-slate-600">Payin / Payment Callback URL:</span>
                                <code class="font-mono text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded text-[11px] select-all">{{ url('/xenith/callback') }}</code>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 bg-white p-2.5 rounded-lg border border-slate-200">
                                <span class="font-bold text-slate-600">Redirect / Return URL:</span>
                                <code class="font-mono text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded text-[11px] select-all">{{ url('/xenith/return') }}</code>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end">
                        <button
                            type="submit"
                            class="flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-5 py-2.5 rounded-xl font-bold text-xs transition shadow-sm cursor-pointer"
                        >
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Konfigurasi Payment Gateway</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

@if($hasNewRecoveryCodes)
    <!-- ========================================================== -->
    <!-- POPUP OTOMATIS KODE CADANGAN 2FA (RECOVERY CODES DOWNLOAD) -->
    <!-- ========================================================== -->
    <div id="recovery-codes-data" class="hidden" data-payload="{{ json_encode($recoveryMetaPayload) }}"></div>
    <div id="modal-2fa-recovery-codes" class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm z-[70] flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-emerald-200 overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-700 via-teal-700 to-slate-900 p-6 text-white relative">
                <button
                    type="button"
                    onclick="closeRecoveryCodesModal()"
                    class="absolute top-4 right-4 p-1.5 text-emerald-100 hover:text-white hover:bg-white/15 rounded-lg transition cursor-pointer"
                    title="Tutup"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center mb-3">
                    <i data-lucide="key-round" class="w-6 h-6 text-amber-300"></i>
                </div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 text-[10px] font-black uppercase tracking-wider mb-1">
                    2FA Google Authenticator Aktif
                </span>
                <h3 class="text-xl font-extrabold tracking-tight leading-snug">
                    Simpan &amp; Download Kode Cadangan 2FA
                </h3>
                <p class="text-xs text-emerald-100 mt-1.5 leading-relaxed">
                    Simpan 8 kode cadangan di bawah ini di tempat yang aman. Jika HP Anda hilang atau aplikasi Google Authenticator terhapus, Anda tetap bisa masuk menggunakan kode ini (1 kode untuk 1 kali login).
                </p>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid grid-cols-2 gap-2.5 bg-slate-50 border border-slate-200 rounded-2xl p-4">
                    @foreach($newRecoveryCodes as $idx => $rc)
                        <div class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-center">
                            <span class="text-[9px] font-bold text-slate-400 uppercase mr-1">{{ $idx + 1 }}.</span>
                            <span class="font-mono font-black text-sm text-slate-900 tracking-wider select-all">{{ $rc }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-[11px] text-amber-900 flex items-start gap-2">
                    <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5"></i>
                    <span><strong>Penting:</strong> Demi keamanan, kode cadangan ini hanya ditampilkan satu kali. Silakan klik tombol <strong>Download Kode Cadangan (.txt)</strong> sekarang sebelum menutup jendela ini.</span>
                </div>

                <div class="flex flex-col gap-2.5">
                    <button
                        type="button"
                        onclick="downloadRecoveryCodes()"
                        class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-extrabold text-xs shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Download Kode Cadangan (.txt)</span>
                    </button>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            onclick="copyRecoveryCodes(this)"
                            class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer"
                        >
                            <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            <span>Salin Kode</span>
                        </button>
                        <button
                            type="button"
                            onclick="closeRecoveryCodesModal()"
                            class="py-2.5 px-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold text-xs transition cursor-pointer"
                        >
                            Saya Sudah Menyimpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

<script>
    function getRecoveryPayload() {
        const el = document.getElementById('recovery-codes-data');
        if (!el || !el.dataset.payload) return null;
        try {
            return JSON.parse(el.dataset.payload);
        } catch (e) {
            return null;
        }
    }

    function buildRecoveryTextContent(payload) {
        const lines = [
            '================================================================',
            'DOCVERIFY IPPTI — KODE CADANGAN 2FA (GOOGLE AUTHENTICATOR)',
            'Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia',
            '================================================================',
            '',
            'Nama Pengguna    : ' + payload.name,
            'No. Anggota IPPTI: ' + payload.sk_number,
            'Email Akun       : ' + payload.email,
            'Tanggal Dibuat   : ' + payload.generated_at,
            '',
            'DAFTAR 8 KODE CADANGAN (SEKALI PAKAI):',
            '----------------------------------------------------------------',
        ];
        (payload.codes || []).forEach((code, idx) => {
            lines.push('  ' + (idx + 1) + '. ' + code);
        });
        lines.push(
            '----------------------------------------------------------------',
            '',
            'PETUNJUK PENTING:',
            '- Simpan file ini di tempat yang aman (jangan dibagikan ke orang lain).',
            '- Setiap kode hanya dapat dipakai 1 kali untuk login jika HP/Google',
            '  Authenticator Anda hilang atau tidak dapat diakses.',
            '- Anda dapat membuat ulang kode cadangan baru kapan saja melalui menu',
            '  Profil & Layanan -> Keamanan Login & 2FA di https://ver.ippti.or.id',
            '================================================================'
        );
        return lines.join('\r\n');
    }

    function downloadRecoveryCodes() {
        const payload = getRecoveryPayload();
        if (!payload || !payload.codes || !payload.codes.length) return;
        const text = buildRecoveryTextContent(payload);
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const slug = (payload.sk_number && payload.sk_number !== '-')
            ? payload.sk_number.replace(/[^A-Za-z0-9_-]/g, '')
            : payload.email.replace(/[^A-Za-z0-9_-]/g, '_');
        const a = document.createElement('a');
        a.href = url;
        a.download = 'DocVerify-IPPTI-Kode-Cadangan-2FA-' + slug + '.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function copyRecoveryCodes(btnEl) {
        const payload = getRecoveryPayload();
        if (!payload || !payload.codes || !payload.codes.length) return;
        const text = payload.codes.join('\n');
        navigator.clipboard.writeText(text).then(() => {
            if (btnEl) {
                const orig = btnEl.innerHTML;
                btnEl.innerHTML = '<i data-lucide="check" class="w-4 h-4 text-emerald-600"></i> <span>Tersalin!</span>';
                if (window.lucide) lucide.createIcons();
                setTimeout(() => {
                    btnEl.innerHTML = orig;
                    if (window.lucide) lucide.createIcons();
                }, 2000);
            }
        }).catch(() => {
            alert('Kode cadangan:\n' + text);
        });
    }

    function printRecoveryCodes() {
        const payload = getRecoveryPayload();
        if (!payload || !payload.codes || !payload.codes.length) return;
        const w = window.open('', '_blank', 'width=640,height=640');
        if (!w) return;
        const safeText = buildRecoveryTextContent(payload).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        w.document.write('<html><head><title>Kode Cadangan 2FA DocVerify IPPTI</title></head><body style="font-family:monospace;padding:24px;white-space:pre-wrap;font-size:13px;line-height:1.6;">' + safeText + '</body></html>');
        w.document.close();
        w.focus();
        w.print();
    }

    function closeRecoveryCodesModal() {
        const modal = document.getElementById('modal-2fa-recovery-codes');
        if (modal) modal.classList.add('hidden');
    }

    function filterReqLangOptions(keyword) {
        const q = (keyword || '').trim().toLowerCase();
        document.querySelectorAll('#req-lang-grid .req-lang-item').forEach(el => {
            const lbl = el.getAttribute('data-lang-label') || '';
            el.style.display = (!q || lbl.includes(q)) ? '' : 'none';
        });
    }

    function updateReqLangSummary() {
        const checked = [];
        document.querySelectorAll('#req-lang-grid .req-lang-item').forEach(el => {
            const cb = el.querySelector('input[type="checkbox"]');
            if (cb && cb.checked) {
                checked.push(cb.value);
                el.className = 'req-lang-item flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer transition select-none border-emerald-500 bg-emerald-50 text-emerald-900';
            } else {
                el.className = 'req-lang-item flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer transition select-none border-slate-200 bg-white text-slate-700 hover:border-amber-300';
            }
        });
        const countEl = document.getElementById('req-lang-count');
        if (countEl) countEl.innerText = checked.length + ' arah bahasa dipilih';
    }

    function filterProfileLangOptions(keyword) {
        const q = (keyword || '').trim().toLowerCase();
        document.querySelectorAll('#profile-lang-grid .profile-lang-item').forEach(el => {
            const lbl = el.getAttribute('data-lang-label') || '';
            el.style.display = (!q || lbl.includes(q)) ? '' : 'none';
        });
    }

    function updateProfileLangSummary() {
        const checked = [];
        document.querySelectorAll('#profile-lang-grid .profile-lang-item').forEach(el => {
            const cb = el.querySelector('input[type="checkbox"]');
            if (cb && cb.checked) {
                checked.push(cb.value);
                el.className = 'profile-lang-item flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer transition select-none border-emerald-500 bg-emerald-50 text-emerald-900';
            } else {
                el.className = 'profile-lang-item flex items-center gap-2 px-3 py-2 rounded-lg border cursor-pointer transition select-none border-slate-200 bg-white text-slate-700 hover:border-emerald-300';
            }
        });
        const countEl = document.getElementById('profile-lang-count');
        const previewEl = document.getElementById('profile-lang-preview-text');
        if (countEl) countEl.innerText = checked.length + ' arah bahasa dipilih';
        if (previewEl) previewEl.innerText = checked.length > 0 ? checked.join(', ') : 'Belum ada arah bahasa dipilih';
    }

    function previewImage(input) {
        const file = input.files[0];
        if (file) {
            const preview = document.getElementById('profile-preview');
            const icon = document.getElementById('profile-icon');
            
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            if (icon) {
                icon.classList.add('hidden');
            }
        }
    }

    function toggle2faMethodPanel(val) {
        const panel = document.getElementById('panel-totp-setup');
        if (!panel) return;
        if (val === 'totp') {
            panel.classList.remove('hidden');
        } else {
            panel.classList.add('hidden');
        }
    }

    async function processMembershipPayment(type, btnEl) {
        const origHtml = btnEl ? btnEl.innerHTML : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<div class="w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin"></div> <span>Menyiapkan Pembayaran...</span>';
        }

        try {
            const response = await fetch('/payment/membership/create', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ type: type })
            });
            const data = await response.json();
            if (data.success && data.payment_url) {
                window.location.href = data.payment_url;
            } else {
                alert(data.error || 'Gagal menyiapkan tautan pembayaran keanggotaan.');
            }
        } catch (e) {
            alert('Kesalahan jaringan: ' + e.message);
        } finally {
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.innerHTML = origHtml;
                if (window.lucide) lucide.createIcons();
            }
        }
    }
</script>
@endsection
