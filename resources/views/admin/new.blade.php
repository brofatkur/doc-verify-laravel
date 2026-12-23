@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
        <a href="/admin" class="p-2 hover:bg-slate-200 rounded-xl transition text-slate-500">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Dokumen Baru</h1>
            <p class="text-slate-500 text-sm mt-1">Daftarkan dokumen terjemahan tersumpah baru ke dalam sistem resmi.</p>
        </div>
    </div>

    <!-- Points Info Banner -->
    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="p-2.5 bg-amber-50 text-amber-600 rounded-xl border border-amber-200/60">
                <i data-lucide="coins" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs text-slate-500 font-medium">Biaya Poin Registrasi Dokumen</p>
                <p class="text-sm font-bold text-slate-800">1.000 Poin / dokumen</p>
            </div>
        </div>
        <div class="text-right">
            <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">Saldo Poin Anda</p>
            <p class="text-sm font-black font-mono {{ (Auth::user()->points ?? 0) <= 10000 ? 'text-amber-600' : 'text-emerald-600' }}">
                {{ number_format(Auth::user()->points ?? 0, 0, ',', '.') }} Poin
            </p>
        </div>
    </div>

    <!-- Anti-Fraud QR Edit Lock Info Banner -->
    @php
        $cfgEditDays = \App\Models\Document::editWindowDays();
        $cfgMaxEdits = \App\Models\Document::maxEditCount();
    @endphp
    <div class="bg-amber-50/80 border border-amber-200 rounded-2xl p-4 flex items-start gap-3 text-amber-950">
        <div class="p-2 bg-amber-100 text-amber-700 rounded-xl flex-shrink-0 mt-0.5">
            <i data-lucide="shield-check" class="w-4 h-4"></i>
        </div>
        <div class="space-y-0.5 text-xs leading-relaxed">
            <p class="font-extrabold text-amber-950">Aturan Penguncian Data QR (Maks. {{ $cfgMaxEdits }}× Edit dalam {{ $cfgEditDays }} Hari)</p>
            <p class="text-amber-900/90">
                Pastikan seluruh data sudah sesuai sebelum menyimpan. Setelah dokumen didaftarkan, data hanya dapat diubah maksimal <strong>{{ $cfgMaxEdits }} kali</strong> dalam jangka waktu <strong>{{ $cfgEditDays }} hari</strong> sejak waktu pendaftaran. Setelah batas waktu atau kuota edit tercapai, <strong>data QR terkunci permanen</strong> demi menjaga keabsahan verifikasi.
            </p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-visible">
        <form action="/admin/documents" method="POST" class="p-6 space-y-6">
            @csrf
            
            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-xl text-sm font-semibold leading-snug">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label htmlFor="registration_number" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Nomor Registrasi</label>
                    <input
                        type="text"
                        id="registration_number"
                        name="registration_number"
                        value="{{ old('registration_number') }}"
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-medium text-slate-800 placeholder-slate-400"
                        placeholder="Kosongkan untuk nomor otomatis"
                    />
                </div>

                <div class="space-y-2">
                    <label htmlFor="document_date" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal Dokumen</label>
                    <input
                        type="date"
                        id="document_date"
                        name="document_date"
                        value="{{ old('document_date', date('Y-m-d')) }}"
                        required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-medium text-slate-800"
                    />
                </div>

                <div class="space-y-2 md:col-span-2">
                    <label htmlFor="client_name" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama di Dokumen</label>
                    <input
                        type="text"
                        id="client_name"
                        name="client_name"
                        value="{{ old('client_name') }}"
                        required
                        class="w-full px-4 py-3 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-medium text-slate-800 placeholder-slate-400"
                        placeholder="Contoh: Zaki Syah Iqbal"
                    />
                    <p class="text-xs text-slate-400">Nama ini akan disamarkan secara otomatis pada halaman verifikasi publik (contoh: Z*** S*** I***).</p>
                </div>

                @php
                    $oldDocType = old('document_type', '');
                    $oldNewDocTypeCustom = old('new_document_type', '');
                    $initialDocTypeDisplay = $oldDocType === '__NEW__' ? $oldNewDocTypeCustom : $oldDocType;
                    $docTypeOptionsList = $documentTypes->pluck('name')->values()->all();
                    $docTypeOptionsJson = json_encode($docTypeOptionsList, JSON_UNESCAPED_UNICODE);
                @endphp
                <div class="space-y-2 md:col-span-2">
                    <div class="flex items-center justify-between gap-2">
                        <label for="document_type_combo" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider">Tipe Dokumen</label>
                        <span id="doctype-status-badge" class="{{ $initialDocTypeDisplay ? '' : 'hidden' }} inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $oldDocType === '__NEW__' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                            {{ $oldDocType === '__NEW__' ? '+ Tipe Baru' : 'Tipe Resmi Terpilih' }}
                        </span>
                    </div>

                    <div id="doctype-combobox-wrapper" class="relative">
                        <input type="hidden" id="document_type_value" name="document_type" value="{{ $oldDocType }}" />
                        <input type="hidden" id="new_document_type_value" name="new_document_type" value="{{ $oldNewDocTypeCustom }}" />

                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input
                                type="text"
                                id="document_type_combo"
                                value="{{ $initialDocTypeDisplay }}"
                                autocomplete="off"
                                required
                                placeholder="Cari atau pilih tipe dokumen (misal: KTP, Akta Kelahiran, Ijazah)..."
                                class="w-full pl-10 pr-16 py-3 border border-slate-200 rounded-xl bg-white focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition-all duration-200 text-sm font-semibold text-slate-800 placeholder-slate-400"
                            />
                            <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                <button
                                    type="button"
                                    id="btn-clear-doctype"
                                    onclick="clearDocTypeCombo()"
                                    class="{{ $initialDocTypeDisplay ? '' : 'hidden' }} p-1 text-slate-400 hover:text-rose-500 rounded-lg transition cursor-pointer"
                                    title="Hapus pilihan"
                                >
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                                <button
                                    type="button"
                                    onclick="toggleDocTypeDropdown()"
                                    class="p-1 text-slate-400 hover:text-slate-700 rounded-lg transition cursor-pointer"
                                    title="Buka daftar tipe dokumen"
                                >
                                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Unified Dropdown Results Panel -->
                        <div id="doctype-dropdown" class="hidden absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl z-40 max-h-64 overflow-y-auto divide-y divide-slate-100">
                            <!-- Rendered dynamically by JS -->
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-400">
                        Ketik untuk mencari dari daftar resmi. Jika tidak ditemukan, klik <strong class="text-emerald-700">+ Tambah tipe dokumen baru</strong> di bawah daftar hasil.
                    </p>
                </div>

                @php
                    $userAllowedLangs = isset($allowedLanguagePairs) ? $allowedLanguagePairs : (Auth::user() ? Auth::user()->allowedLanguagePairs() : []);
                    $selectedNewLang = old('language_pair', count($userAllowedLangs) === 1 ? $userAllowedLangs[0] : '');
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
                                <option value="{{ $allowedDir }}" {{ $selectedNewLang === $allowedDir ? 'selected' : '' }}>
                                    {{ $allowedDir }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-500 flex items-center gap-1.5">
                            <i data-lucide="lock" class="w-3.5 h-3.5 text-emerald-600 flex-shrink-0"></i>
                            <span>
                                Anda hanya dapat menginput arah bahasa yang tercantum di SK resmi Anda (<strong>{{ implode(', ', $userAllowedLangs) }}</strong>).
                                Punya SK arah bahasa baru? <a href="/admin/profile#pengajuan-perubahan-sk" class="text-emerald-700 font-bold hover:underline">Ajukan perubahan SK di Profil</a>.
                            </span>
                        </p>
                    @else
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs space-y-2">
                            <p class="font-extrabold flex items-center gap-1.5">
                                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
                                <span>Arah Bahasa SK Belum Terdaftar di Profil Anda</span>
                            </p>
                            <p class="leading-relaxed">Anda belum dapat mendaftarkan dokumen karena daftar arah bahasa SK Kemenkum RI pada profil Anda masih kosong. Silakan ajukan perubahan arah bahasa dengan mengunggah SK Kemenkum RI terbaru untuk disetujui Admin IPPTI.</p>
                            <a href="/admin/profile#pengajuan-perubahan-sk" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-bold text-xs transition">
                                <i data-lucide="file-up" class="w-3.5 h-3.5"></i>
                                <span>Ajukan Arah Bahasa &amp; Upload SK di Profil</span>
                            </a>
                        </div>
                    @endif
                </div>
            </div>



            <div class="pt-6 flex justify-end gap-3 border-t border-slate-100">
                <a href="/admin" class="px-6 py-2.5 border border-slate-300 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 active:scale-[0.98] transition-all duration-150 text-sm">
                    Batal
                </a>
                <button
                    type="submit"
                    @if(empty($userAllowedLangs)) disabled @endif
                    class="flex items-center gap-2 px-6 py-2.5 {{ empty($userAllowedLangs) ? 'bg-slate-300 text-slate-500 cursor-not-allowed' : 'bg-emerald-600 hover:bg-emerald-700 text-white hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.98] cursor-pointer shadow-sm' }} rounded-xl font-semibold transition-all duration-200 text-sm"
                >
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Dokumen</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const DOC_TYPE_OPTIONS = {!! $docTypeOptionsJson !!};
    const comboInput = document.getElementById('document_type_combo');
    const hiddenDocType = document.getElementById('document_type_value');
    const hiddenNewDocType = document.getElementById('new_document_type_value');
    const dropdownEl = document.getElementById('doctype-dropdown');
    const clearBtn = document.getElementById('btn-clear-doctype');
    const statusBadge = document.getElementById('doctype-status-badge');
    const wrapperEl = document.getElementById('doctype-combobox-wrapper');
    let activeIdx = -1;

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function updateDocTypeBadge(mode) {
        if (!statusBadge) return;
        if (mode === 'existing') {
            statusBadge.textContent = 'Tipe Resmi Terpilih';
            statusBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200';
        } else if (mode === 'new') {
            statusBadge.textContent = '+ Tipe Baru (otomatis disimpan)';
            statusBadge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200';
        } else {
            statusBadge.className = 'hidden';
        }
    }

    function selectExistingDocType(name) {
        comboInput.value = name;
        hiddenDocType.value = name;
        hiddenNewDocType.value = '';
        if (clearBtn) clearBtn.classList.remove('hidden');
        updateDocTypeBadge('existing');
        closeDocTypeDropdown();
    }

    function selectNewDocType(rawName) {
        const clean = String(rawName || '').replace(/\s+/g, ' ').trim();
        if (clean.length < 2) return;
        comboInput.value = clean;
        hiddenDocType.value = '__NEW__';
        hiddenNewDocType.value = clean;
        if (clearBtn) clearBtn.classList.remove('hidden');
        updateDocTypeBadge('new');
        closeDocTypeDropdown();
    }

    function clearDocTypeCombo() {
        comboInput.value = '';
        hiddenDocType.value = '';
        hiddenNewDocType.value = '';
        if (clearBtn) clearBtn.classList.add('hidden');
        updateDocTypeBadge('none');
        renderDocTypeDropdown('');
        openDocTypeDropdown();
        comboInput.focus();
    }

    function openDocTypeDropdown() {
        dropdownEl.classList.remove('hidden');
    }

    function closeDocTypeDropdown() {
        dropdownEl.classList.add('hidden');
        activeIdx = -1;
    }

    function toggleDocTypeDropdown() {
        if (dropdownEl.classList.contains('hidden')) {
            renderDocTypeDropdown(comboInput.value);
            openDocTypeDropdown();
            comboInput.focus();
        } else {
            closeDocTypeDropdown();
        }
    }

    function renderDocTypeDropdown(query) {
        const q = String(query || '').trim();
        const qLower = q.toLowerCase();
        const matches = qLower
            ? DOC_TYPE_OPTIONS.filter(opt => opt.toLowerCase().includes(qLower))
            : DOC_TYPE_OPTIONS;
        const hasExactMatch = qLower !== '' && DOC_TYPE_OPTIONS.some(opt => opt.toLowerCase() === qLower);

        let html = '';
        const visibleMatches = matches.slice(0, 60);

        visibleMatches.forEach((opt, i) => {
            const isSelected = hiddenDocType.value === opt;
            html += `
                <button
                    type="button"
                    data-combo-item="existing"
                    data-val="${escapeHtml(opt)}"
                    class="w-full text-left px-4 py-2.5 text-sm flex items-center justify-between gap-2 transition cursor-pointer ${isSelected ? 'bg-emerald-50 text-emerald-900 font-bold' : 'text-slate-700 hover:bg-slate-50 font-medium'}"
                >
                    <span class="truncate">${escapeHtml(opt)}</span>
                    ${isSelected ? '<span class="text-[10px] font-extrabold text-emerald-600 flex-shrink-0">Dipilih</span>' : ''}
                </button>
            `;
        });

        if (matches.length > 60) {
            html += `<div class="px-4 py-2 text-[11px] text-slate-400 bg-slate-50/70">Menampilkan 60 dari ${matches.length} hasil — ketik lebih spesifik untuk menyaring...</div>`;
        }

        if (q.length >= 2 && !hasExactMatch) {
            html += `
                <button
                    type="button"
                    data-combo-item="new"
                    data-val="${escapeHtml(q)}"
                    class="w-full text-left px-4 py-3 bg-emerald-50/80 hover:bg-emerald-100/90 text-emerald-900 transition cursor-pointer flex items-center gap-2.5"
                >
                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center font-black text-xs flex-shrink-0">+</span>
                    <div class="min-w-0">
                        <p class="text-xs font-extrabold text-emerald-950 truncate">Tambah tipe dokumen baru: "${escapeHtml(q)}"</p>
                        <p class="text-[10px] text-emerald-700 font-medium">Akan otomatis disimpan ke Master Tipe Dokumen (hindari nomor surat/tanggal)</p>
                    </div>
                </button>
            `;
        } else if (visibleMatches.length === 0) {
            html += `<div class="px-4 py-3 text-xs text-slate-400 text-center">Ketik minimal 2 karakter untuk mencari atau menambah tipe dokumen baru.</div>`;
        }

        dropdownEl.innerHTML = html;
        activeIdx = -1;

        dropdownEl.querySelectorAll('[data-combo-item]').forEach(btn => {
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                const type = btn.getAttribute('data-combo-item');
                const val = btn.getAttribute('data-val');
                if (type === 'existing') {
                    selectExistingDocType(val);
                } else {
                    selectNewDocType(val);
                }
            });
        });
    }

    if (comboInput) {
        comboInput.addEventListener('focus', () => {
            renderDocTypeDropdown(comboInput.value);
            openDocTypeDropdown();
        });

        comboInput.addEventListener('input', () => {
            const val = comboInput.value;
            if (clearBtn) clearBtn.classList.toggle('hidden', !val.trim());
            // Reset hidden selection until user picks or submits
            const exact = DOC_TYPE_OPTIONS.find(opt => opt.toLowerCase() === val.trim().toLowerCase());
            if (exact) {
                hiddenDocType.value = exact;
                hiddenNewDocType.value = '';
                updateDocTypeBadge('existing');
            } else if (val.trim().length >= 2) {
                hiddenDocType.value = '__NEW__';
                hiddenNewDocType.value = val.trim();
                updateDocTypeBadge('new');
            } else {
                hiddenDocType.value = '';
                hiddenNewDocType.value = '';
                updateDocTypeBadge('none');
            }
            renderDocTypeDropdown(val);
            openDocTypeDropdown();
        });

        comboInput.addEventListener('keydown', (e) => {
            const items = dropdownEl.querySelectorAll('[data-combo-item]');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (dropdownEl.classList.contains('hidden')) {
                    renderDocTypeDropdown(comboInput.value);
                    openDocTypeDropdown();
                }
                if (items.length > 0) {
                    activeIdx = (activeIdx + 1) % items.length;
                    items.forEach((el, idx) => el.classList.toggle('bg-emerald-100/70', idx === activeIdx));
                    items[activeIdx].scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (items.length > 0) {
                    activeIdx = (activeIdx - 1 + items.length) % items.length;
                    items.forEach((el, idx) => el.classList.toggle('bg-emerald-100/70', idx === activeIdx));
                    items[activeIdx].scrollIntoView({ block: 'nearest' });
                }
            } else if (e.key === 'Enter' && !dropdownEl.classList.contains('hidden')) {
                e.preventDefault();
                const target = activeIdx >= 0 ? items[activeIdx] : items[0];
                if (target) {
                    const type = target.getAttribute('data-combo-item');
                    const val = target.getAttribute('data-val');
                    if (type === 'existing') selectExistingDocType(val);
                    else selectNewDocType(val);
                }
            } else if (e.key === 'Escape') {
                closeDocTypeDropdown();
            }
        });

        // Ensure hidden values are synced cleanly before form submit
        const parentForm = comboInput.closest('form');
        if (parentForm) {
            parentForm.addEventListener('submit', () => {
                const raw = comboInput.value.replace(/\s+/g, ' ').trim();
                if (!raw) return;
                const exact = DOC_TYPE_OPTIONS.find(opt => opt.toLowerCase() === raw.toLowerCase());
                if (exact) {
                    hiddenDocType.value = exact;
                    hiddenNewDocType.value = '';
                } else {
                    hiddenDocType.value = '__NEW__';
                    hiddenNewDocType.value = raw;
                }
            });
        }
    }

    document.addEventListener('click', (e) => {
        if (wrapperEl && !wrapperEl.contains(e.target)) {
            closeDocTypeDropdown();
        }
    });
</script>
@endsection
