@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex justify-between items-center">
        <div class="flex items-center gap-4">
            <a href="/admin" class="p-2 hover:bg-slate-200 rounded-xl transition text-slate-500">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Edit Dokumen</h1>
                <p class="text-slate-500 text-sm mt-1">Ubah rincian metadata dokumen terjemahan resmi Anda.</p>
            </div>
        </div>

        <!-- Archive Button Form -->
        <form action="/admin/documents/{{ $document->id }}/archive" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengarsipkan dokumen ini? Dokumen yang diarsipkan tidak dapat diubah kembali dan status verifikasinya akan ditandai sebagai Dibatalkan.')">
            @csrf
            <button type="submit" class="flex items-center gap-2 px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl border border-rose-200 font-semibold transition cursor-pointer text-sm shadow-sm">
                <i data-lucide="archive" class="w-4 h-4"></i>
                <span>Arsipkan Dokumen</span>
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <form action="/admin/documents/{{ $document->id }}/update" method="POST" class="p-6 space-y-6">
            @csrf
            
            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-xl text-sm font-semibold leading-snug">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- ID Dokumen (Readonly) -->
                <div class="space-y-2 md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">ID Dokumen (Kriptografis)</label>
                    <input
                        type="text"
                        value="{{ $document->document_id }}"
                        disabled
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-bold text-slate-500 cursor-not-allowed outline-none"
                    />
                    <p class="text-xs text-slate-400">ID Dokumen unik diterbitkan sistem dan tidak dapat diubah.</p>
                </div>

                <div class="space-y-2">
                    <label for="registration_number" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Nomor Registrasi</label>
                    <input
                        type="text"
                        id="registration_number"
                        name="registration_number"
                        value="{{ old('registration_number', $document->registration_number) }}"
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-medium text-slate-800 placeholder-slate-400"
                        placeholder="Contoh: REG-001"
                    />
                </div>

                <div class="space-y-2">
                    <label for="document_date" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal Dokumen</label>
                    <input
                        type="date"
                        id="document_date"
                        name="document_date"
                        value="{{ old('document_date', $document->document_date ? $document->document_date->format('Y-m-d') : date('Y-m-d')) }}"
                        required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-medium text-slate-800"
                    />
                </div>

                <div class="space-y-2 md:col-span-2">
                    <label for="client_name" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama di Dokumen</label>
                    <input
                        type="text"
                        id="client_name"
                        name="client_name"
                        value="{{ old('client_name', $document->client_name) }}"
                        required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-medium text-slate-800 placeholder-slate-400"
                        placeholder="Contoh: Zaki Syah Iqbal"
                    />
                </div>

                @php
                    $currentDocTypeVal = old('document_type', $document->document_type);
                    $oldEditNewDocType = old('new_document_type', '');
                    $isEditNewDocType = $currentDocTypeVal === '__NEW__';
                    $selectableDocTypeNames = $documentTypes->pluck('name')->all();
                    $hasLegacyDocType = !$isEditNewDocType && !empty($currentDocTypeVal) && !in_array($currentDocTypeVal, $selectableDocTypeNames, true);
                @endphp
                <div class="space-y-2.5 md:col-span-2">
                    <div class="flex items-center justify-between gap-2">
                        <label for="document_type" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Tipe Dokumen</label>
                        <button
                            type="button"
                            id="btn-toggle-new-doctype"
                            onclick="toggleNewDocumentType()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition cursor-pointer"
                        >
                            <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                            <span>Tambah Tipe Baru</span>
                        </button>
                    </div>

                    <!-- Quick Search Filter for Master Document Types -->
                    <div class="relative">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            type="text"
                            id="document_type_search"
                            oninput="filterDocumentTypeOptions(this.value)"
                            placeholder="Cari tipe dokumen (misal: KTP, Akta Kelahiran, Ijazah, Rekening Koran)..."
                            class="w-full pl-9 pr-4 py-2 border border-slate-200 rounded-xl bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition text-xs font-medium text-slate-700 placeholder-slate-400"
                        />
                    </div>

                    <select
                        id="document_type"
                        name="document_type"
                        required
                        onchange="handleDocumentTypeSelectChange(this.value)"
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-semibold text-slate-800 cursor-pointer"
                    >
                        <option value="">-- Pilih Tipe Dokumen Resmi --</option>
                        @if($hasLegacyDocType)
                            <option value="{{ $currentDocTypeVal }}" selected>
                                {{ $currentDocTypeVal }} (Tersimpan Saat Ini)
                            </option>
                        @endif
                        @foreach($documentTypes as $type)
                            <option value="{{ $type->name }}" {{ $currentDocTypeVal === $type->name ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                        <option value="__NEW__" {{ $isEditNewDocType ? 'selected' : '' }} class="font-bold text-emerald-700">
                            + Tambah Tipe Dokumen Baru (jika tidak ada di daftar)...
                        </option>
                    </select>

                    <!-- Conditional Input for Adding a New Standardized Document Type -->
                    <div id="new-doctype-box" class="{{ $isEditNewDocType ? '' : 'hidden' }} p-4 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2">
                        <label for="new_document_type" class="block text-xs font-extrabold text-emerald-900">
                            Nama Tipe Dokumen Baru <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="new_document_type"
                            name="new_document_type"
                            value="{{ $oldEditNewDocType }}"
                            maxlength="120"
                            {{ $isEditNewDocType ? 'required' : '' }}
                            placeholder="Contoh: Akta Pengakuan Anak, Surat Keterangan Ahli Waris"
                            class="w-full px-3.5 py-2.5 border border-emerald-300 bg-white rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none text-sm font-semibold text-slate-800 placeholder-slate-400"
                        />
                        <p class="text-[11px] text-emerald-800 leading-relaxed">
                            Masukkan nama jenis dokumen secara umum &amp; baku (<strong>jangan mencantumkan nomor surat/sertifikat atau tanggal</strong>). Tipe baru ini akan otomatis ditambahkan ke daftar pilihan Master Tipe Dokumen.
                        </p>
                    </div>
                </div>

                @php
                    $userAllowedLangs = isset($allowedLanguagePairs) ? $allowedLanguagePairs : (Auth::user() ? Auth::user()->allowedLanguagePairs() : []);
                    $currentDocLang = old('language_pair', $document->language_pair);
                    $matchedCurrentLang = Auth::user() ? Auth::user()->matchAllowedLanguagePair($currentDocLang) : $currentDocLang;
                    $selectedEditLang = $matchedCurrentLang ?: (count($userAllowedLangs) === 1 ? $userAllowedLangs[0] : '');
                @endphp
                <div class="space-y-2 md:col-span-2">
                    <label for="language_pair" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        Pasangan Bahasa <span class="text-emerald-600 normal-case font-bold">(Terkunci Sesuai SK Kemenkum RI Anda)</span>
                    </label>
                    @if(!empty($userAllowedLangs))
                        <select
                            id="language_pair"
                            name="language_pair"
                            required
                            class="w-full px-4 py-3 border border-emerald-300 bg-emerald-50/30 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-bold text-slate-800 cursor-pointer"
                        >
                            @if(count($userAllowedLangs) > 1)
                                <option value="">-- Pilih Pasangan Bahasa Sesuai SK Anda --</option>
                            @endif
                            @foreach($userAllowedLangs as $allowedDir)
                                <option value="{{ $allowedDir }}" {{ $selectedEditLang === $allowedDir ? 'selected' : '' }}>
                                    {{ $allowedDir }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 flex items-center gap-1.5">
                            <i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-600 flex-shrink-0"></i>
                            <span>Terkunci sesuai arah bahasa SK Anda (<strong>{{ implode(', ', $userAllowedLangs) }}</strong>).</span>
                        </p>
                    @else
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs space-y-2">
                            <p class="font-extrabold">Arah Bahasa SK Belum Terdaftar di Profil Anda</p>
                            <p>Silakan ajukan penambahan arah bahasa dengan mengunggah SK Kemenkum RI melalui menu <a href="/admin/profile#pengajuan-perubahan-sk" class="underline font-bold">Profil &amp; Layanan</a>.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="pt-6 flex justify-end gap-3 border-t border-slate-100">
                <a href="/admin" class="px-6 py-2.5 border border-slate-300 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 active:scale-[0.98] transition-all duration-150 text-sm">
                    Batal
                </a>
                <button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-semibold hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.98] transition-all duration-200 shadow-sm text-sm cursor-pointer">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function handleDocumentTypeSelectChange(val) {
        const box = document.getElementById('new-doctype-box');
        const input = document.getElementById('new_document_type');
        const searchInput = document.getElementById('document_type_search');
        if (!box || !input) return;

        if (val === '__NEW__') {
            box.classList.remove('hidden');
            input.required = true;
            if (!input.value.trim() && searchInput && searchInput.value.trim().length >= 2) {
                input.value = searchInput.value.trim();
            }
            setTimeout(() => input.focus(), 50);
        } else {
            box.classList.add('hidden');
            input.required = false;
        }
    }

    function toggleNewDocumentType() {
        const select = document.getElementById('document_type');
        if (!select) return;
        if (select.value === '__NEW__') {
            select.value = '';
            handleDocumentTypeSelectChange('');
        } else {
            select.value = '__NEW__';
            handleDocumentTypeSelectChange('__NEW__');
        }
    }

    function filterDocumentTypeOptions(query) {
        const select = document.getElementById('document_type');
        if (!select) return;
        const q = (query || '').toLowerCase().trim();
        let matchCount = 0;
        Array.from(select.options).forEach(opt => {
            if (opt.value === '' || opt.value === '__NEW__') {
                opt.hidden = false;
                return;
            }
            const matched = !q || opt.text.toLowerCase().includes(q);
            opt.hidden = !matched;
            if (matched) matchCount++;
        });
        if (q && matchCount === 0) {
            select.value = '__NEW__';
            handleDocumentTypeSelectChange('__NEW__');
        }
    }
</script>
@endsection
