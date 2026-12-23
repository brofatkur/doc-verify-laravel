@extends('layouts.app')

@section('content')
<div class="space-y-8">
    @if($isSuperAdmin || (isset($isAdmin) && $isAdmin))
        <!-- ========================================== -->
        <!--         SUPER ADMIN / ADMIN DASHBOARD      -->
        <!-- ========================================== -->
        @php
            $pendingApplicantsCount = isset($translators)
                ? $translators->where('role', 'TRANSLATOR')->filter(fn($u) => !$u->isVerifiedTranslator())->count()
                : 0;
        @endphp
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-200 pb-5">
            <div>
                <div class="flex items-center gap-2 text-emerald-700 font-bold text-xs bg-emerald-50 border border-emerald-100 px-3 py-1 rounded-full w-max mb-2.5">
                    <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                    <span class="tracking-wider uppercase">PORTAL AUDIT NASIONAL IPPTI</span>
                </div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Ikhtisar Registrasi Nasional</h1>
                <p class="text-slate-500 text-sm mt-1">Sistem audit terpadu untuk registrasi penerjemah tersumpah dan dokumen resmi se-Indonesia.</p>
            </div>
        </div>

        @if(isset($pendingSkChangeRequests) && $pendingSkChangeRequests->isNotEmpty())
            <!-- ========================================================== -->
            <!-- NOTIFIKASI & PERSETUJUAN PERUBAHAN DATA SK / ARAH BAHASA   -->
            <!-- ========================================================== -->
            <div class="bg-indigo-50 border-2 border-indigo-300 rounded-2xl p-5 space-y-4 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="p-2.5 bg-indigo-600 text-white rounded-xl flex-shrink-0 shadow-xs">
                            <i data-lucide="file-badge" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-200 text-indigo-900">
                                    {{ $pendingSkChangeRequests->count() }} Pengajuan Pending
                                </span>
                            </div>
                            <h3 class="font-extrabold text-base text-indigo-950 mt-0.5">
                                Pengajuan Perubahan Data SK Kemenkum RI &amp; Arah Bahasa Menunggu Persetujuan Admin
                            </h3>
                            <p class="text-xs text-indigo-900 font-medium">
                                Periksa salinan dokumen SK Kemenkum RI terbaru yang diunggah penerjemah sebelum menyetujui atau menolak perubahan data.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($pendingSkChangeRequests as $req)
                        @php
                            $reqPayload = [
                                'id' => $req->id,
                                'name' => $req->user ? $req->user->name : '-',
                                'sk_number' => $req->user ? $req->user->sk_number : '-',
                                'old_no_sk' => $req->old_no_sk_kemenkum ?: '-',
                                'old_tgl_sk' => $req->old_tgl_sk ?: '-',
                                'old_langs' => $req->old_language_services ?: '-',
                                'req_no_sk' => $req->requested_no_sk_kemenkum ?: '',
                                'req_tgl_sk' => $req->requested_tgl_sk ?: '',
                                'req_langs' => $req->requested_language_services ?: '',
                                'sk_doc' => $req->sk_document_path ?: '',
                                'notes' => $req->notes ?: '',
                            ];
                        @endphp
                        <div class="bg-white border border-indigo-200 rounded-xl p-4 space-y-3 shadow-2xs">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-2.5 border-b border-slate-100">
                                <div>
                                    <p class="font-extrabold text-sm text-slate-900">
                                        {{ $req->user ? $req->user->name : 'Penerjemah' }}
                                        <span class="ml-1.5 px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px]">No. Anggota: {{ $req->user ? $req->user->sk_number : '-' }}</span>
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $req->user ? $req->user->email : '' }} &bull; Diajukan {{ $req->created_at->format('d/m/Y H:i') }} WIB
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($req->sk_document_path)
                                        <a
                                            href="{{ $req->sk_document_path }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1.5 px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-xs font-bold transition"
                                        >
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                            <span>Lihat SK Terbaru</span>
                                        </a>
                                    @endif
                                    <button
                                        type="button"
                                        data-payload="{{ json_encode($reqPayload) }}"
                                        onclick="openApproveSkModal(JSON.parse(this.dataset.payload))"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-extrabold shadow-xs transition cursor-pointer"
                                    >
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                        <span>Tinjau &amp; Setujui</span>
                                    </button>
                                    <button
                                        type="button"
                                        data-payload="{{ json_encode($reqPayload) }}"
                                        onclick="openRejectSkModal(JSON.parse(this.dataset.payload))"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold transition cursor-pointer"
                                    >
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                        <span>Tolak</span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                <div class="bg-slate-50 border border-slate-200/80 rounded-lg p-3 space-y-1">
                                    <p class="text-[10px] font-bold uppercase text-slate-400">Data Terdaftar Saat Ini</p>
                                    <p><strong>No. SK:</strong> <span class="font-mono text-slate-700">{{ $req->old_no_sk_kemenkum ?: '-' }}</span></p>
                                    <p><strong>Tgl SK:</strong> {{ $req->old_tgl_sk ?: '-' }}</p>
                                    <p><strong>Arah Bahasa:</strong> {{ $req->old_language_services ?: '-' }}</p>
                                </div>
                                <div class="bg-emerald-50/70 border border-emerald-200 rounded-lg p-3 space-y-1">
                                    <p class="text-[10px] font-bold uppercase text-emerald-700">Perubahan yang Diajukan</p>
                                    <p><strong>No. SK Baru:</strong> <span class="font-mono font-bold text-emerald-950">{{ $req->requested_no_sk_kemenkum ?: '-' }}</span></p>
                                    <p><strong>Tgl SK Baru:</strong> <span class="font-bold text-emerald-950">{{ $req->requested_tgl_sk ?: '-' }}</span></p>
                                    <p><strong>Arah Bahasa Baru:</strong> <span class="font-bold text-emerald-950">{{ $req->requested_language_services ?: '-' }}</span></p>
                                </div>
                            </div>
                            @if($req->notes)
                                <p class="text-[11px] text-slate-600 bg-slate-50 px-3 py-2 rounded-lg border border-slate-100">
                                    <strong>Catatan Penerjemah:</strong> "{{ $req->notes }}"
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Modal Approve SK Change Request -->
            @php
                $dashMasterLangs = isset($languageDirections) && count($languageDirections) > 0
                    ? $languageDirections
                    : \App\Models\LanguageDirection::orderBy('name', 'asc')->get();
            @endphp
            <div id="modal-approve-sk-change" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-emerald-50/60">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Setujui Perubahan Data SK &amp; Arah Bahasa</h3>
                            <p id="approve-sk-subtitle" class="text-xs text-slate-600"></p>
                        </div>
                        <button type="button" onclick="closeApproveSkModal()" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg cursor-pointer">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <form id="form-approve-sk-change" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div id="approve-sk-doc-box" class="hidden p-3 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-blue-900">Dokumen SK Kemenkum RI Terbaru Terlampir:</span>
                            <a id="approve-sk-doc-link" href="#" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition">
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                <span>Buka Berkas SK</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="approve-no-sk" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor SK Kemenkum RI (Final)</label>
                                <input id="approve-no-sk" name="no_sk_kemenkum" type="text" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold font-mono text-slate-900 focus:outline-none focus:border-emerald-500" />
                            </div>
                            <div>
                                <label for="approve-tgl-sk" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal SK Kemenkum RI (Final)</label>
                                <input id="approve-tgl-sk" name="tgl_sk" type="text" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-500" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Arah Bahasa Disetujui (Master Data Baku — Admin dapat menyesuaikan)</label>
                            <div id="approve-lang-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-48 overflow-y-auto p-2.5 border border-slate-200 rounded-xl bg-slate-50">
                                @foreach($dashMasterLangs as $dir)
                                    <label class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 cursor-pointer text-xs font-semibold">
                                        <input type="checkbox" name="language_services[]" value="{{ $dir->name }}" class="w-3.5 h-3.5 rounded accent-emerald-600 cursor-pointer flex-shrink-0" />
                                        <span>{{ $dir->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="approve-admin-notes" class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Catatan Admin (Opsional)</label>
                            <input id="approve-admin-notes" name="admin_notes" type="text" placeholder="Contoh: Diverifikasi sesuai salinan SK Kemenkum RI 2026." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-emerald-500" />
                        </div>

                        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                            <button type="button" onclick="closeApproveSkModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-sm cursor-pointer">Setujui &amp; Terapkan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Reject SK Change Request -->
            <div id="modal-reject-sk-change" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-100 overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-rose-50/60">
                        <div>
                            <h3 class="text-base font-extrabold text-rose-950">Tolak Pengajuan Perubahan SK</h3>
                            <p id="reject-sk-subtitle" class="text-xs text-rose-700"></p>
                        </div>
                        <button type="button" onclick="closeRejectSkModal()" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg cursor-pointer">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <form id="form-reject-sk-change" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label for="reject-admin-notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Alasan Penolakan <span class="text-rose-500">*</span></label>
                            <textarea id="reject-admin-notes" name="admin_notes" rows="3" required placeholder="Contoh: Berkas SK tidak terbaca atau arah bahasa yang diajukan tidak tercantum pada SK Kemenkum RI." class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-rose-500"></textarea>
                        </div>
                        <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                            <button type="button" onclick="closeRejectSkModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold shadow-sm cursor-pointer">Tolak Pengajuan</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function normalizeDashLangKey(s) {
                    return (s || '').toLowerCase().replace(/[–—]/g, '-').replace(/perancis/g, 'prancis').replace(/\s*-\s*/g, '-').replace(/\s+/g, ' ').trim();
                }
                function openApproveSkModal(data) {
                    document.getElementById('form-approve-sk-change').action = '/admin/sk-change-requests/' + data.id + '/approve';
                    document.getElementById('approve-sk-subtitle').innerText = data.name + ' (No. Anggota: ' + data.sk_number + ')';
                    document.getElementById('approve-no-sk').value = data.req_no_sk || '';
                    document.getElementById('approve-tgl-sk').value = data.req_tgl_sk || '';
                    document.getElementById('approve-admin-notes').value = '';

                    const docBox = document.getElementById('approve-sk-doc-box');
                    const docLink = document.getElementById('approve-sk-doc-link');
                    if (data.sk_doc) {
                        docLink.href = data.sk_doc;
                        docBox.classList.remove('hidden');
                    } else {
                        docBox.classList.add('hidden');
                    }

                    const normFull = normalizeDashLangKey(data.req_langs || '');
                    const parts = (data.req_langs || '').split(/[,;\r\n&]+|\s+dan\s+/i).map(normalizeDashLangKey).filter(Boolean);
                    document.querySelectorAll('#approve-lang-grid input[type="checkbox"]').forEach(cb => {
                        const k = normalizeDashLangKey(cb.value);
                        cb.checked = !!(normFull && (parts.includes(k) || normFull.includes(k)));
                    });

                    document.getElementById('modal-approve-sk-change').classList.remove('hidden');
                    if (window.lucide) lucide.createIcons();
                }
                function closeApproveSkModal() {
                    document.getElementById('modal-approve-sk-change').classList.add('hidden');
                }
                function openRejectSkModal(data) {
                    document.getElementById('form-reject-sk-change').action = '/admin/sk-change-requests/' + data.id + '/reject';
                    document.getElementById('reject-sk-subtitle').innerText = data.name + ' (No. Anggota: ' + data.sk_number + ')';
                    document.getElementById('reject-admin-notes').value = '';
                    document.getElementById('modal-reject-sk-change').classList.remove('hidden');
                    if (window.lucide) lucide.createIcons();
                }
                function closeRejectSkModal() {
                    document.getElementById('modal-reject-sk-change').classList.add('hidden');
                }
            </script>
        @endif

        @if($pendingApplicantsCount > 0)
            <div class="bg-amber-50 border-2 border-amber-300 text-amber-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="p-2.5 bg-amber-500 text-white rounded-xl flex-shrink-0 shadow-xs">
                        <i data-lucide="user-check" class="w-5 h-5"></i>
                    </div>
                    <div class="space-y-1">
                        <p class="font-extrabold text-sm text-amber-950">
                            {{ $pendingApplicantsCount }} Pendaftar Anggota Baru IPPTI Menunggu Verifikasi Admin
                        </p>
                        <p class="text-xs text-amber-800 font-medium leading-relaxed">
                            Terdapat pendaftar penerjemah tersumpah baru yang telah membuat akun tetapi belum dapat menginput dokumen sebelum diverifikasi oleh Admin.
                        </p>
                    </div>
                </div>
                <a href="/admin/users" class="inline-flex items-center gap-2 px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex-shrink-0">
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    <span>Tinjau & Verifikasi Pendaftar</span>
                </a>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl text-xs font-bold leading-snug">
                {{ $errors->first() }}
            </div>
        @endif

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs font-bold leading-snug">
                {{ session('success') }}
            </div>
        @endif

        <!-- Banner Notifikasi Wajib Aktivasi 2FA Google Authenticator -->
        @if(!Auth::user()->hasTwoFactorEnabled())
            <div class="bg-blue-50 border-2 border-blue-300 text-blue-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="p-3 bg-blue-600 text-white rounded-xl flex-shrink-0 shadow-xs">
                        <i data-lucide="shield-alert" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-blue-200 text-blue-900">Keamanan Akun Wajib (2FA)</span>
                        </div>
                        <h3 class="font-extrabold text-base text-blue-950">Wajib Aktifkan OTP 2FA Google Authenticator</h3>
                        <p class="text-xs text-blue-900 font-medium leading-relaxed">
                            Setiap anggota IPPTI wajib mengaktifkan <strong>Autentikasi Dua Faktor (2FA) menggunakan Google Authenticator</strong> untuk melindungi akun dan keabsahan dokumen terjemahan tersumpah Anda.
                        </p>
                    </div>
                </div>
                <a href="/admin/profile?setup_2fa=1#security-2fa" class="inline-flex items-center gap-2 px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex-shrink-0">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                    <span>Aktifkan 2FA Sekarang</span>
                </a>
            </div>
        @endif

        <!-- Metric Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div class="p-3.5 bg-emerald-50 text-emerald-600 rounded-xl">
                    <i data-lucide="users" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-3xl font-black text-slate-900">{{ $totalTranslators }}</p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-0.5">Penerjemah Terdaftar</p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div class="p-3.5 bg-blue-50 text-blue-600 rounded-xl">
                    <i data-lucide="file-text" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-3xl font-black text-slate-900">{{ $totalDocs }}</p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-0.5">Total Dokumen Terdaftar</p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div class="p-3.5 bg-amber-50 text-amber-500 rounded-xl">
                    <i data-lucide="qr-code" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-3xl font-black text-slate-900">{{ $totalQrCodes }}</p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-0.5">Verifikasi QR Aktif</p>
                </div>
            </div>
        </div>

        <!-- Document Type Distribution (REV-10 — Grouped into Clean Official Categories) -->
        @if(isset($docTypeStats) && !$docTypeStats->isEmpty())
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i data-lucide="pie-chart" class="w-4 h-4 text-emerald-600"></i>
                        <span>Distribusi Tipe Dokumen Resmi</span>
                    </h3>
                    <span class="text-[11px] font-semibold text-slate-500">
                        {{ $docTypeStats->count() }} kategori utama
                        @if(isset($rawDocTypeVariantsCount) && $rawDocTypeVariantsCount > $docTypeStats->count())
                            &bull; Dikelompokkan dari <strong class="text-slate-700">{{ number_format($rawDocTypeVariantsCount, 0, ',', '.') }}</strong> variasi penulisan
                        @endif
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
                    @foreach($docTypeStats as $stat)
                        @php
                            $percentage = $totalDocs > 0 ? round(($stat->count / $totalDocs) * 100, 1) : 0;
                            $variantsCount = $stat->variants_count ?? 1;
                            $sampleText = $stat->sample_variants_text ?? $stat->document_type;
                        @endphp
                        <div class="bg-slate-50 border border-slate-200/70 hover:border-emerald-300 transition rounded-xl p-3.5 space-y-1.5" title="Mencakup: {{ $sampleText }}">
                            <span class="block text-slate-600 text-[11px] font-extrabold tracking-tight leading-snug line-clamp-2 min-h-[28px]">{{ $stat->document_type }}</span>
                            <div class="flex items-baseline justify-between gap-1.5">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-xl font-black text-slate-900">{{ number_format($stat->count, 0, ',', '.') }}</span>
                                    <span class="text-xs text-emerald-700 font-bold">({{ $percentage }}%)</span>
                                </div>
                                @if($variantsCount > 1)
                                    <span class="text-[10px] font-semibold text-slate-400">{{ $variantsCount }} variasi</span>
                                @endif
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1 overflow-hidden">
                                <div class="bg-emerald-600 h-1.5 rounded-full" style="width: {{ min(100, max(2, $percentage)) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif



        <!-- Log Audit Dokumen -->
        <div class="space-y-4 pt-2">
            <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="file-text" class="w-5 h-5 text-emerald-600"></i>
                <span>Log Audit Registrasi Dokumen Nasional</span>
            </h2>
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                <!-- Search Filter Bar (REV-18) -->
                <div class="p-4 border-b border-slate-200 bg-slate-50/50 flex items-center gap-3">
                    <div class="relative flex-1 max-w-md">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <input
                            type="text"
                            id="superadmin-document-search"
                            oninput="filterSuperadminDocuments()"
                            placeholder="Cari dokumen nasional (nama pemilik/klien, registrasi, ID, tipe)..."
                            class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition text-sm text-slate-800"
                        />
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table id="superadmin-table" class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">ID Dokumen</th>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Nomor Registrasi</th>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama di Dokumen</th>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Tipe Dokumen</th>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Arah Bahasa</th>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Penerjemah</th>
                                <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Aksi QR</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @if($documents->isEmpty())
                                <tr>
                                    <td colSpan={7} className="px-6 py-12 text-center text-slate-400">
                                        Belum ada dokumen terjemahan yang diunggah ke sistem.
                                    </td>
                                </tr>
                            @else
                                @foreach($documents as $doc)
                                    <tr class="hover:bg-slate-50/40 transition-colors duration-150" data-search-text="{{ strtolower($doc->document_id . ' ' . $doc->registration_number . ' ' . $doc->client_name . ' ' . $doc->document_type . ' ' . $doc->language_pair . ' ' . ($doc->translator->name ?? '')) }}">
                                        <td class="px-6 py-4 font-mono font-bold text-emerald-600">
                                            {{ $doc->document_id }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-700 font-semibold font-mono text-xs">{{ $doc->registration_number }}</td>
                                        <td class="px-6 py-4 text-slate-800 font-semibold text-xs">
                                            {{ $doc->client_name }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-600 truncate max-w-[150px] font-medium" title="{{ $doc->document_type }}">{{ $doc->document_type }}</td>
                                        <td class="px-6 py-4">
                                            <span class="text-slate-700 font-semibold bg-slate-100 border border-slate-200/50 px-2 py-0.5 rounded text-xs">
                                                {{ $doc->language_pair }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-slate-800 text-xs">{{ $doc->translator->name }}</div>
                                            <div class="text-[10px] text-slate-400 font-medium font-mono mt-0.5">No. Anggota: {{ $doc->translator->sk_number }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            @include('admin.partials.qr_actions', ['doc' => $doc])
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @else
        <!-- ========================================== -->
        <!--            TRANSLATOR DASHBOARD            -->
        <!-- ========================================== -->
        @php
            $isVerifiedTranslator = Auth::user()->isVerifiedTranslator();
            $isMembershipExpired = Auth::user()->isMembershipExpired();
            $d1 = max(1, (int)\App\Models\Setting::get('member_reminder_days_1', 30));
            $d2 = max(1, (int)\App\Models\Setting::get('member_reminder_days_2', 10));
            $isExpiringSoon = Auth::user()->isExpiringSoon(max($d1, $d2));
            $canInputDocs = Auth::user()->canInputDocuments();
            $vStatus = strtolower(Auth::user()->verification_status ?? 'approved');
            $regDate = Auth::user()->effective_registered_at;
            $actDate = Auth::user()->effective_activated_at;
            $expDate = Auth::user()->effective_expired_at;
            $daysLeft = Auth::user()->daysUntilExpiry();
            $regFee = (float)\App\Models\Setting::get('member_registration_fee', 850000);
            $renFee = (float)\App\Models\Setting::get('member_renewal_fee', 700000);
        @endphp
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-200 pb-5">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    @if(Auth::user()->isPro())
                        <span class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-xs font-black bg-amber-100 text-amber-800 border border-amber-300 shadow-xs">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-amber-600"></i> AKUN PRO
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            AKUN REGULER (TRIAL)
                        </span>
                        <a href="/admin/upgrade" class="text-xs font-black text-amber-600 hover:text-amber-700 hover:underline flex items-center gap-1">
                            <i data-lucide="zap" class="w-3.5 h-3.5 fill-amber-500 text-amber-500"></i> Upgrade Pro
                        </a>
                    @endif

                    @if(!$isVerifiedTranslator)
                        @if($vStatus === 'rejected')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                                <i data-lucide="x-circle" class="w-3.5 h-3.5 text-rose-600"></i> PERLU REVISI VERIFIKASI
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300">
                                <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600"></i> MENUNGGU VERIFIKASI ADMIN
                            </span>
                        @endif
                    @elseif($isMembershipExpired)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-rose-100 text-rose-800 border border-rose-300">
                            <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600"></i> KEANGGOTAAN EXPIRED ({{ $expDate ? $expDate->format('d/m/Y') : '' }})
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i> ANGGOTA AKTIF (s/d {{ $expDate ? $expDate->format('d/m/Y') : '-' }})
                        </span>
                    @endif
                </div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Manajemen Dokumen</h1>
                <p class="text-slate-500 text-sm mt-1">Daftarkan dokumen terjemahan tersumpah Anda dan kelola kode QR verifikasi publik.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                <!-- Export Excel Button (Always available for Translators) -->
                <button
                    type="button"
                    onclick="openExportExcelModal()"
                    class="flex items-center gap-2 border border-emerald-200 hover:border-emerald-500 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 px-4 py-2.5 rounded-xl font-bold transition cursor-pointer text-sm shadow-sm"
                    title="Export data dokumen penerjemahan ke file Excel (.xlsx) sesuai rentang waktu"
                >
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                    <span>Export Excel</span>
                </button>

                @if($canInputDocs)
                    <!-- Excel Import Button (Active) -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2">
                        <div>
                            <input
                                type="file"
                                id="excel-upload-input"
                                onchange="handleExcelImport(this)"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                            />
                            <label
                                for="excel-upload-input"
                                id="btn-import-excel"
                                class="flex items-center gap-2 border border-slate-200 hover:border-emerald-500 hover:text-emerald-700 bg-white text-gray-700 px-4 py-2.5 rounded-xl font-semibold transition cursor-pointer text-sm shadow-sm"
                            >
                                <i data-lucide="upload" class="w-4 h-4 text-gray-400"></i>
                                <span>Impor Excel</span>
                            </label>
                        </div>
                        <a
                            href="/template-impor-dokumen.csv"
                            download
                            class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:underline flex items-center gap-1 px-1 py-1"
                            title="Unduh template Excel/CSV yang benar"
                        >
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Unduh Template</span>
                        </a>
                    </div>

                    <a
                        href="/admin/documents/new"
                        class="flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-semibold shadow-sm hover:-translate-y-0.5 transition-all duration-200 text-sm cursor-pointer"
                    >
                        <i data-lucide="plus" class="w-4 h-4 stroke-[3px]"></i>
                        <span>Dokumen Baru</span>
                    </a>
                @else
                    <!-- Locked Buttons when Unverified or Expired -->
                    <button
                        type="button"
                        onclick="alert('{{ $isMembershipExpired ? 'Masa aktif keanggotaan tahunan Anda telah Expired. Silakan perpanjang keanggotaan terlebih dahulu.' : 'Fitur Impor Dokumen belum aktif. Silakan tunggu Pengurus Admin IPPTI memverifikasi akun keanggotaan Anda.' }}')"
                        class="flex items-center gap-2 border border-slate-200 bg-slate-100 text-slate-400 px-4 py-2.5 rounded-xl font-semibold text-sm cursor-not-allowed"
                    >
                        <i data-lucide="lock" class="w-4 h-4 text-slate-400"></i>
                        <span>Impor Excel (Terkunci)</span>
                    </button>

                    <button
                        type="button"
                        onclick="alert('{{ $isMembershipExpired ? 'Masa aktif keanggotaan tahunan Anda telah Expired. Silakan perpanjang keanggotaan terlebih dahulu.' : 'Fitur Input Dokumen Baru belum aktif. Silakan tunggu Pengurus Admin IPPTI memverifikasi akun keanggotaan Anda.' }}')"
                        class="flex items-center justify-center gap-2 bg-slate-300 text-slate-500 px-5 py-2.5 rounded-xl font-semibold text-sm cursor-not-allowed"
                    >
                        <i data-lucide="lock" class="w-4 h-4"></i>
                        <span>Dokumen Baru (Terkunci)</span>
                    </button>
                @endif
            </div>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-xl text-xs font-bold leading-snug">
                {{ $errors->first() }}
            </div>
        @endif

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs font-bold leading-snug">
                {{ session('success') }}
            </div>
        @endif

        <!-- Banner Notifikasi Wajib Aktivasi 2FA Google Authenticator -->
        @if(!Auth::user()->hasTwoFactorEnabled())
            <div class="bg-blue-50 border-2 border-blue-300 text-blue-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="p-3 bg-blue-600 text-white rounded-xl flex-shrink-0 shadow-xs">
                        <i data-lucide="shield-alert" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-blue-200 text-blue-900">Keamanan Akun Wajib (2FA)</span>
                        </div>
                        <h3 class="font-extrabold text-base text-blue-950">Wajib Aktifkan OTP 2FA Google Authenticator</h3>
                        <p class="text-xs text-blue-900 font-medium leading-relaxed">
                            Setiap anggota IPPTI wajib mengaktifkan <strong>Autentikasi Dua Faktor (2FA) menggunakan Google Authenticator</strong> untuk melindungi akun dan keabsahan dokumen terjemahan tersumpah Anda.
                        </p>
                    </div>
                </div>
                <a href="/admin/profile?setup_2fa=1#security-2fa" class="inline-flex items-center gap-2 px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex-shrink-0">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                    <span>Aktifkan 2FA Sekarang</span>
                </a>
            </div>
        @endif

        <!-- Banner Status Verifikasi Anggota Baru IPPTI (Jika Belum Diverifikasi Admin) -->
        @if(!$isVerifiedTranslator)
            @if($vStatus === 'rejected')
                <div class="bg-rose-50 border-2 border-rose-300 text-rose-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="p-3 bg-rose-600 text-white rounded-xl flex-shrink-0 shadow-xs">
                            <i data-lucide="shield-alert" class="w-6 h-6"></i>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-200 text-rose-900">Verifikasi Ditolak / Perlu Revisi</span>
                            </div>
                            <h3 class="font-extrabold text-base text-rose-950">Pendaftaran Keanggotaan Anda Memerlukan Perbaikan Data</h3>
                            <p class="text-xs text-rose-800 font-medium leading-relaxed">
                                <strong>Catatan Admin IPPTI:</strong> "{{ Auth::user()->rejection_reason ?: 'Mohon lengkapi Nomor SK Menteri Hukum RI dan dokumen pendukung Anda pada halaman Profil.' }}"
                            </p>
                            <p class="text-[11px] text-rose-700">
                                Silakan perbarui informasi SK atau berkas Anda di menu <strong>Profil & Layanan</strong> untuk mengajukan verifikasi ulang.
                            </p>
                        </div>
                    </div>
                    <a href="/admin/profile" class="inline-flex items-center gap-2 px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex-shrink-0">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                        <span>Perbaiki Data Profil & SK</span>
                    </a>
                </div>
            @else
                <div class="bg-amber-50 border-2 border-amber-300 text-amber-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="p-3 bg-amber-500 text-white rounded-xl flex-shrink-0 shadow-xs">
                            <i data-lucide="clock" class="w-6 h-6"></i>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-200 text-amber-900">Status: Menunggu Verifikasi Admin</span>
                                <span class="text-xs font-mono font-bold text-amber-800">No. Reg/Anggota: {{ Auth::user()->sk_number }}</span>
                            </div>
                            <h3 class="font-extrabold text-base text-amber-950">Akun Pendaftar Anggota Baru IPPTI Sedang Ditinjau</h3>
                            <p class="text-xs text-amber-900 font-medium leading-relaxed">
                                Terima kasih telah mendaftar sebagai Anggota IPPTI & Penerjemah Tersumpah. Saat ini Anda sudah dapat login dan melengkapi profil, namun <strong>fitur Input Data Dokumen Baru & Impor Dokumen belum aktif</strong> hingga Pengurus Admin IPPTI selesai memverifikasi data SK Kemenkum RI Anda ({{ Auth::user()->effective_no_sk }}).
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                        @if($regFee > 0)
                            <button
                                type="button"
                                onclick="processMembershipPayment('initial', this)"
                                class="inline-flex items-center gap-2 px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-xs transition cursor-pointer"
                            >
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                                <span>Bayar Daftar Awal (Rp {{ number_format($regFee, 0, ',', '.') }})</span>
                            </button>
                        @endif
                        <a href="/admin/profile" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 rounded-xl text-xs font-extrabold shadow-xs transition">
                            <i data-lucide="user-check" class="w-4 h-4 text-amber-600"></i>
                            <span>Cek / Lengkapi Profil</span>
                        </a>
                    </div>
                </div>
            @endif
        @elseif($isMembershipExpired)
            <!-- Banner Keanggotaan Tahunan Expired -->
            <div class="bg-rose-50 border-2 border-rose-300 text-rose-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="p-3 bg-rose-600 text-white rounded-xl flex-shrink-0 shadow-xs">
                        <i data-lucide="calendar-x" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-200 text-rose-900">Keanggotaan Tahunan Expired</span>
                            <span class="text-xs font-mono font-bold text-rose-800">Berakhir pada: {{ $expDate ? $expDate->translatedFormat('d F Y') : '-' }}</span>
                        </div>
                        <h3 class="font-extrabold text-base text-rose-950">Masa Aktif Keanggotaan Tahunan IPPTI Anda Telah Berakhir</h3>
                        <p class="text-xs text-rose-900 font-medium leading-relaxed">
                            Fitur <strong>Input Data Dokumen Baru & Impor Dokumen</strong> dinonaktifkan sementara hingga Anda melakukan perpanjangan keanggotaan tahunan sebesar <strong>Rp {{ number_format($renFee, 0, ',', '.') }} / Tahun</strong>. Pengingat otomatis juga telah dikirimkan ke Email (<strong>{{ Auth::user()->email }}</strong>) & WhatsApp (<strong>{{ Auth::user()->whatsapp ?: '-' }}</strong>).
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    onclick="processMembershipPayment('renewal', this)"
                    class="inline-flex items-center gap-2 px-5 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex-shrink-0 cursor-pointer"
                >
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                    <span>Bayar Perpanjangan (Rp {{ number_format($renFee, 0, ',', '.') }})</span>
                </button>
            </div>
        @elseif($isExpiringSoon)
            <!-- Banner Notifikasi Peringatan Masa Aktif Akan Segera Expired -->
            <div class="bg-amber-50 border-2 border-amber-300 text-amber-950 p-5 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <div class="p-3 bg-amber-500 text-white rounded-xl flex-shrink-0 shadow-xs">
                        <i data-lucide="bell-ring" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-200 text-amber-900">Pengingat Perpanjangan Tahunan (H-{{ $daysLeft <= min($d1, $d2) ? min($d1, $d2) : max($d1, $d2) }})</span>
                            <span class="text-xs font-mono font-bold text-amber-800">Sisa {{ $daysLeft }} Hari (s/d {{ $expDate ? $expDate->translatedFormat('d F Y') : '-' }})</span>
                        </div>
                        <h3 class="font-extrabold text-base text-amber-950">Masa Aktif Keanggotaan IPPTI Anda Akan Segera Berakhir</h3>
                        <p class="text-xs text-amber-900 font-medium leading-relaxed">
                            Masa aktif keanggotaan tahunan Anda akan berakhir pada <strong>{{ $expDate ? $expDate->translatedFormat('d F Y') : '-' }}</strong> (pengingat otomatis H-{{ max($d1, $d2) }} & H-{{ min($d1, $d2) }} juga telah dikirim ke Email <strong>{{ Auth::user()->email }}</strong> & WhatsApp <strong>{{ Auth::user()->whatsapp ?: '-' }}</strong>). Silakan lakukan pembayaran perpanjangan tahunan sebesar <strong>Rp {{ number_format($renFee, 0, ',', '.') }}</strong> agar layanan input dokumen tetap aktif tanpa gangguan.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    onclick="processMembershipPayment('renewal', this)"
                    class="inline-flex items-center gap-2 px-5 py-3 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex-shrink-0 cursor-pointer"
                >
                    <i data-lucide="credit-card" class="w-4 h-4"></i>
                    <span>Bayar Perpanjangan (Rp {{ number_format($renFee, 0, ',', '.') }})</span>
                </button>
            </div>
        @endif

        <!-- Low Balance Polite Reminder Alert (points <= low_point_threshold) -->
        @if(Auth::check() && Auth::user()->points <= (int)\App\Models\Setting::get('low_point_threshold', 20000))
            <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4.5 rounded-2xl text-xs font-semibold flex items-start justify-between gap-4 shadow-xs">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                    <div class="space-y-1">
                        <p class="font-bold text-amber-950 text-sm">Pengingat Saldo Poin Layanan IPPTI</p>
                        <p class="leading-relaxed">
                            Demi kelancaran penggunaan layanan verifikasi dokumen IPPTI, mohon untuk melakukan pengisian ulang (top-up) poin saldo Anda. Saldo poin Anda saat ini tersisa <strong class="font-black text-amber-700 font-mono text-xs">{{ number_format(Auth::user()->points, 0, ',', '.') }} Poin</strong> (Biaya registrasi: 1.000 Poin / dokumen).
                        </p>
                    </div>
                </div>
                @if(Auth::user()->isReguler())
                    <a href="/admin/upgrade" class="flex-shrink-0 flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white px-4 py-2 rounded-xl text-xs font-extrabold shadow-sm transition">
                        <i data-lucide="zap" class="w-3.5 h-3.5 fill-white"></i>
                        <span>Upgrade Pro</span>
                    </a>
                @endif
            </div>
        @endif

        <!-- Translator Metrics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div class="p-3.5 bg-amber-50 text-amber-600 rounded-xl">
                        <i data-lucide="coins" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <p class="text-3xl font-black text-slate-900">{{ number_format(Auth::user()->points ?? 0, 0, ',', '.') }}</p>
                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-0.5">Saldo Poin Penggunaan</p>
                    </div>
                </div>
                <button
                    onclick="openIpaymuModal()"
                    class="flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs cursor-pointer"
                    title="Top-Up Saldo Poin Mandiri via iPaymu"
                >
                    <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                    <span>Top-Up</span>
                </button>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div class="p-3.5 bg-emerald-50 text-emerald-600 rounded-xl">
                    <i data-lucide="file-text" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-3xl font-black text-slate-900">{{ $totalDocs }}</p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-0.5">Total Dokumen Terdaftar</p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center gap-4">
                <div class="p-3.5 bg-blue-50 text-blue-600 rounded-xl">
                    <i data-lucide="qr-code" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-3xl font-black text-slate-900">{{ $totalQrCodes }}</p>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mt-0.5">QR Verifikasi Terbit</p>
                </div>
            </div>
        </div>

        <!-- Translator Document Type Distribution Statistics -->
        @if(isset($docTypeStats) && !$docTypeStats->isEmpty())
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                        <i data-lucide="pie-chart" class="w-4 h-4 text-emerald-600"></i>
                        <span>Statistik Tipe Dokumen Saya</span>
                    </h3>
                    <div class="flex items-center gap-3">
                        <span class="text-[11px] font-semibold text-slate-500">
                            {{ $docTypeStats->count() }} kategori
                            @if(isset($rawDocTypeVariantsCount) && $rawDocTypeVariantsCount > $docTypeStats->count())
                                &bull; Dari <strong class="text-slate-700">{{ number_format($rawDocTypeVariantsCount, 0, ',', '.') }}</strong> variasi penulisan
                            @endif
                        </span>
                        @if($docTypeStats->count() > 8)
                            <button
                                type="button"
                                id="btn-toggle-translator-stats"
                                onclick="toggleTranslatorDocStats()"
                                class="text-[11px] font-bold text-emerald-700 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2.5 py-1 rounded-lg transition cursor-pointer"
                            >
                                Lihat Semua ({{ $docTypeStats->count() }})
                            </button>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3.5">
                    @foreach($docTypeStats as $idx => $stat)
                        @php
                            $percentage = $totalDocs > 0 ? round(($stat->count / $totalDocs) * 100, 1) : 0;
                            $variantsCount = $stat->variants_count ?? 1;
                            $sampleText = $stat->sample_variants_text ?? $stat->document_type;
                            $isExtra = $idx >= 8;
                        @endphp
                        <div class="{{ $isExtra ? 'hidden translator-stat-extra ' : '' }}bg-slate-50 border border-slate-200/70 hover:border-emerald-300 transition rounded-xl p-3.5 space-y-1.5" title="Mencakup: {{ $sampleText }}">
                            <span class="block text-slate-600 text-[11px] font-extrabold tracking-tight leading-snug line-clamp-2 min-h-[28px]">{{ $stat->document_type }}</span>
                            <div class="flex items-baseline justify-between gap-1.5">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-xl font-black text-slate-900">{{ number_format($stat->count, 0, ',', '.') }}</span>
                                    <span class="text-xs text-emerald-700 font-bold">({{ $percentage }}%)</span>
                                </div>
                                @if($variantsCount > 1)
                                    <span class="text-[10px] font-semibold text-slate-400">{{ $variantsCount }} variasi</span>
                                @endif
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-1.5 mt-1 overflow-hidden">
                                <div class="bg-emerald-600 h-1.5 rounded-full" style="width: {{ min(100, max(2, $percentage)) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @if($docTypeStats->count() > 8)
                <script>
                    function toggleTranslatorDocStats() {
                        const extras = document.querySelectorAll('.translator-stat-extra');
                        const btn = document.getElementById('btn-toggle-translator-stats');
                        if (!extras.length || !btn) return;
                        const isCurrentlyHidden = extras[0].classList.contains('hidden');
                        extras.forEach(el => el.classList.toggle('hidden', !isCurrentlyHidden));
                        btn.innerText = isCurrentlyHidden ? 'Ringkas (Top 8)' : 'Lihat Semua ({{ $docTypeStats->count() }})';
                    }
                </script>
            @endif
        @endif

        <!-- Document List -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <!-- Search Filter Bar (REV-04) & Quick Export Excel -->
            <div class="p-4 border-b border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-md">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input
                        type="text"
                        id="document-search-input"
                        oninput="filterTranslatorDocuments()"
                        placeholder="Cari berdasarkan nama pemilik/klien, no registrasi, ID, tipe dokumen..."
                        class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition text-sm text-slate-800 bg-white"
                    />
                </div>
                <button
                    type="button"
                    onclick="openExportExcelModal()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-200 hover:border-emerald-400 rounded-xl text-xs font-extrabold transition shadow-xs cursor-pointer flex-shrink-0"
                >
                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
                    <span>Export Excel (Pilih Rentang Waktu)</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table id="translator-table" class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">ID Dokumen</th>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Nomor Registrasi</th>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama di Dokumen</th>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Tipe Dokumen</th>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Arah Bahasa</th>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider">Tanggal Input</th>
                            <th class="px-6 py-3.5 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @if($documents->isEmpty())
                            <tr>
                                <td colSpan={7} className="px-6 py-16 text-center text-slate-400">
                                    Dokumen belum terdaftar. Silakan tambah dokumen baru secara manual atau impor dari berkas Excel untuk memulai.
                                </td>
                            </tr>
                        @else
                            @foreach($documents as $doc)
                                <tr class="hover:bg-slate-50/40 transition-colors duration-150" data-search-text="{{ strtolower($doc->document_id . ' ' . $doc->registration_number . ' ' . $doc->client_name . ' ' . $doc->document_type . ' ' . $doc->language_pair) }}">
                                    <td class="px-6 py-4 font-mono font-bold text-emerald-600">
                                        {{ $doc->document_id }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-700 font-semibold font-mono text-xs">{{ $doc->registration_number }}</td>
                                    <td class="px-6 py-4 text-slate-800 font-semibold text-xs">
                                        {{ $doc->client_name }}
                                    </td>
                                    <td class="px-6 py-4 text-slate-600 truncate max-w-[200px] font-medium" title="{{ $doc->document_type }}">{{ $doc->document_type }}</td>
                                    <td class="px-6 py-4">
                                        <span class="text-slate-700 font-semibold bg-slate-100 border border-slate-200/50 px-2 py-0.5 rounded text-xs">
                                            {{ $doc->language_pair }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 font-medium">
                                        {{ $doc->document_date->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @include('admin.partials.qr_actions', ['doc' => $doc])
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- ========================================== -->
<!--            EXCEL IMPORT PROGRESS MODAL     -->
<!-- ========================================== -->
@if(!$isSuperAdmin)
    <!-- xlsx.js library CDN to parse Excel locally in browser -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

    <!-- ========================================== -->
    <!--            EXCEL IMPORT PREVIEW MODAL      -->
    <!-- ========================================== -->
    <div id="modal-import-preview" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl p-6 border border-slate-100 max-h-[85vh] flex flex-col justify-between">
            <div class="space-y-4 overflow-y-auto pr-1">
                <div class="flex items-center gap-3">
                    <i data-lucide="eye" class="w-7 h-7 text-blue-650 flex-shrink-0"></i>
                    <div>
                        <h3 class="text-xl font-bold text-slate-800">Preview Data Impor</h3>
                        <p class="text-xs text-slate-400 font-semibold">Tinjau data dari file Excel sebelum disimpan ke database (Transaksi All-or-Nothing).</p>
                    </div>
                </div>

                <!-- Preview Table -->
                <div class="border border-slate-200 rounded-xl overflow-hidden bg-slate-50">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 border-b border-slate-200 text-slate-600">
                            <tr>
                                <th class="px-4 py-2 font-bold uppercase tracking-wider">Nama di Dokumen</th>
                                <th class="px-4 py-2 font-bold uppercase tracking-wider">Tipe Dokumen</th>
                                <th class="px-4 py-2 font-bold uppercase tracking-wider">Pasangan Bahasa</th>
                                <th class="px-4 py-2 font-bold uppercase tracking-wider">No. Reg</th>
                            </tr>
                        </thead>
                        <tbody id="import-preview-rows" class="divide-y divide-slate-250">
                            <!-- Rows dynamically populated -->
                        </tbody>
                    </table>
                </div>

                <div id="import-preview-summary" class="text-xs font-semibold text-slate-500 bg-blue-50/50 border border-blue-100 p-3 rounded-xl">
                    Total records found: 0.
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4 flex-shrink-0">
                <button
                    onclick="cancelImportPreview()"
                    class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-lg text-xs font-semibold transition cursor-pointer"
                >
                    Batalkan
                </button>
                <button
                    id="btn-confirm-import"
                    onclick="submitExcelImport()"
                    class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer shadow-sm"
                >
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Konfirmasi & Impor</span>
                </button>
            </div>
        </div>
    </div>

    <div id="modal-import-result" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl p-6 border border-slate-100 max-h-[80vh] overflow-y-auto">
            <div class="flex items-center gap-3 mb-4">
                <i data-lucide="check-circle" id="import-result-icon" class="w-8 h-8 flex-shrink-0"></i>
                <h3 id="import-result-title" class="text-xl font-bold text-slate-800">Impor Selesai</h3>
            </div>

            <div id="import-result-body" class="space-y-4">
                <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl border border-slate-100">
                    <div class="text-center">
                        <p class="text-2xl font-black text-emerald-600" id="import-success-count">0</p>
                        <p class="text-xs text-slate-500 font-semibold">Berhasil Diimpor</p>
                    </div>
                    <div class="text-center border-l border-slate-200">
                        <p class="text-2xl font-black text-amber-500" id="import-skipped-count">0</p>
                        <p class="text-xs text-slate-500 font-semibold">Dilewati / Duplikat</p>
                    </div>
                </div>

                <div id="import-details-container" class="space-y-2 hidden">
                    <p class="text-sm font-semibold text-slate-700">Detail Impor:</p>
                    <div id="import-details-logs" class="bg-slate-50 border border-slate-100 rounded-xl p-3 max-h-40 overflow-y-auto text-xs font-mono text-slate-600 space-y-1">
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button
                    onclick="closeImportModal()"
                    class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-sm font-semibold transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <script>
        let parsedImportRows = [];

        async function handleExcelImport(input) {
            const file = input.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = (e) => {
                try {
                    const data = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, { type: 'array' });
                    const sheetName = workbook.SheetNames[0];
                    const sheet = workbook.Sheets[sheetName];
                    const rows = XLSX.utils.sheet_to_json(sheet, { defval: "" });

                    if (rows.length === 0) {
                        alert('Berkas Excel kosong.');
                        input.value = '';
                        return;
                    }

                    // Normalize key helper for JS
                    const normalizeKey = (k) => k.toString().toLowerCase().replace(/[^a-z0-9]/g, '');

                    // Validate columns in JS first (REV-22)
                    const firstRow = rows[0];
                    const headers = Object.keys(firstRow);
                    let hasClientName = false;
                    let hasDocType = false;
                    let hasLangPair = false;

                    headers.forEach(h => {
                        const nk = normalizeKey(h);
                        if (['namaklien', 'namadidokumen', 'clientname', 'klien'].includes(nk)) hasClientName = true;
                        if (['tipedokumen', 'documenttype', 'tipe'].includes(nk)) hasDocType = true;
                        if (['arahbahasa', 'pasanganbahasa', 'languagepair', 'bahasa'].includes(nk)) hasLangPair = true;
                    });

                    if (!hasClientName || !hasDocType || !hasLangPair) {
                        alert('Format kolom Excel tidak valid. Pastikan file memiliki kolom: Nama di Dokumen, Tipe Dokumen, dan Pasangan Bahasa.');
                        input.value = '';
                        return;
                    }

                    parsedImportRows = rows;

                    // Render Preview Rows
                    const previewTbody = document.getElementById('import-preview-rows');
                    previewTbody.innerHTML = '';

                    // Display up to 8 rows for preview
                    const previewLimit = Math.min(rows.length, 8);
                    for (let i = 0; i < previewLimit; i++) {
                        const row = rows[i];
                        const normalizedRow = {};
                        Object.keys(row).forEach(k => {
                            normalizedRow[normalizeKey(k)] = row[k];
                        });

                        const client = normalizedRow['namaklien'] || normalizedRow['namadidokumen'] || normalizedRow['clientname'] || normalizedRow['klien'] || '-';
                        const type = normalizedRow['tipedokumen'] || normalizedRow['documenttype'] || normalizedRow['tipe'] || '-';
                        const pair = normalizedRow['arahbahasa'] || normalizedRow['pasanganbahasa'] || normalizedRow['languagepair'] || normalizedRow['bahasa'] || '-';
                        const reg = normalizedRow['noregister'] || normalizedRow['noregistrasi'] || normalizedRow['nomorregistrasi'] || normalizedRow['registrationnumber'] || '<span class="text-slate-400 italic">Otomatis</span>';

                        const tr = document.createElement('tr');
                        tr.className = 'border-b border-slate-100 hover:bg-slate-100/50';
                        tr.innerHTML = `
                            <td class="px-4 py-2 font-medium text-slate-800">${client}</td>
                            <td class="px-4 py-2 text-slate-650">${type}</td>
                            <td class="px-4 py-2 text-slate-650">${pair}</td>
                            <td class="px-4 py-2 font-mono text-slate-650">${reg}</td>
                        `;
                        previewTbody.appendChild(tr);
                    }

                    if (rows.length > 8) {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `<td colspan="4" class="px-4 py-2 text-center text-slate-400 italic bg-slate-50">+ ${rows.length - 8} baris lainnya...</td>`;
                        previewTbody.appendChild(tr);
                    }

                    document.getElementById('import-preview-summary').innerText = `Total ditemukan ${rows.length} dokumen. Klik "Konfirmasi & Impor" untuk menyimpan data ke database.`;
                    document.getElementById('modal-import-preview').classList.remove('hidden');

                } catch (err) {
                    alert('Gagal memproses berkas Excel: ' + err.message);
                    input.value = '';
                }
            };
            reader.readAsArrayBuffer(file);
        }

        function cancelImportPreview() {
            document.getElementById('modal-import-preview').classList.add('hidden');
            document.getElementById('excel-upload-input').value = '';
            parsedImportRows = [];
        }

        async function submitExcelImport() {
            const btn = document.getElementById('btn-confirm-import');
            btn.style.opacity = '0.5';
            btn.style.pointerEvents = 'none';
            btn.innerHTML = '<div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div><span>Mengimpor...</span>';

            try {
                const response = await fetch('/admin/documents/import-json', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ rows: parsedImportRows })
                });

                const res = await response.json();
                document.getElementById('modal-import-preview').classList.add('hidden');
                
                if (res.success) {
                    showImportResult(true, res.importedCount, res.skippedCount, res.errors);
                } else {
                    alert('Impor gagal: ' + (res.error || 'Terjadi kesalahan.'));
                    resetConfirmBtn();
                }
            } catch (err) {
                alert('Terjadi kesalahan jaringan: ' + err.message);
                resetConfirmBtn();
            }

            function resetConfirmBtn() {
                btn.style.opacity = '1';
                btn.style.pointerEvents = 'auto';
                btn.innerHTML = '<i data-lucide="check" class="w-3.5 h-3.5"></i><span>Konfirmasi & Impor</span>';
                lucide.createIcons();
            }
        }

        function showImportResult(success, imported, skipped, errors) {
            const modal = document.getElementById('modal-import-result');
            const icon = document.getElementById('import-result-icon');
            const title = document.getElementById('import-result-title');
            
            const successCount = document.getElementById('import-success-count');
            const skippedCount = document.getElementById('import-skipped-count');
            const detailsContainer = document.getElementById('import-details-container');
            const detailsLogs = document.getElementById('import-details-logs');

            successCount.innerText = imported;
            skippedCount.innerText = skipped;

            if (success) {
                icon.className = "w-8 h-8 text-emerald-500 flex-shrink-0";
                icon.setAttribute('data-lucide', 'check-circle');
                title.innerText = "Impor Selesai";
            } else {
                icon.className = "w-8 h-8 text-rose-500 flex-shrink-0";
                icon.setAttribute('data-lucide', 'alert-triangle');
                title.innerText = "Impor Gagal";
            }

            if (errors && errors.length > 0) {
                detailsLogs.innerHTML = errors.map(err => `<div class="pb-1 border-b border-slate-100/50 last:border-0">${err}</div>`).join('');
                detailsContainer.classList.remove('hidden');
            } else {
                detailsContainer.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            lucide.createIcons();
        }

        function closeImportModal() {
            document.getElementById('modal-import-result').classList.add('hidden');
            window.location.reload();
        }

        // Table search filters (REV-04, REV-18)
        function filterSuperadminDocuments() {
            const query = document.getElementById('superadmin-document-search').value.toLowerCase().trim();
            const rows = document.querySelectorAll('#superadmin-table tbody tr');
            rows.forEach(row => {
                if (row.cells.length < 2) return;
                const dataSearch = row.getAttribute('data-search-text') || '';
                const text = (dataSearch + ' ' + row.textContent).toLowerCase();
                if (!query || text.includes(query)) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }

        function filterTranslatorDocuments() {
            const query = document.getElementById('document-search-input').value.toLowerCase().trim();
            const rows = document.querySelectorAll('#translator-table tbody tr');
            rows.forEach(row => {
                if (row.cells.length < 2) return;
                const dataSearch = row.getAttribute('data-search-text') || '';
                const text = (dataSearch + ' ' + row.textContent).toLowerCase();
                if (!query || text.includes(query)) {
                    row.classList.remove('hidden');
                } else {
                    row.classList.add('hidden');
                }
            });
        }

        function openIpaymuModal() {
            document.getElementById('modal-ipaymu-topup').classList.remove('hidden');
            document.getElementById('ipaymu-error-msg').classList.add('hidden');
            lucide.createIcons();
        }

        function closeIpaymuModal() {
            document.getElementById('modal-ipaymu-topup').classList.add('hidden');
        }

        let modalAppliedVoucher = '';
        let modalDiscountAmount = 0;

        function selectIpaymuPackage(amount) {
            document.getElementById('custom-ipaymu-amount').value = amount;
            modalAppliedVoucher = '';
            modalDiscountAmount = 0;
            const statusMsg = document.getElementById('modal-voucher-status');
            if (statusMsg) statusMsg.classList.add('hidden');
        }

        async function applyModalVoucher() {
            const codeInput = document.getElementById('modal-voucher-code');
            const code = codeInput.value.trim().toUpperCase();
            const amount = parseFloat(document.getElementById('custom-ipaymu-amount').value) || 100000;
            const statusMsg = document.getElementById('modal-voucher-status');
            const btn = document.getElementById('btn-modal-voucher');

            if (!code) {
                statusMsg.innerText = 'Masukkan kode voucher.';
                statusMsg.className = 'text-[11px] font-bold text-rose-600 block';
                return;
            }

            btn.disabled = true;

            try {
                const res = await fetch('/api/vouchers/check', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ code: code, amount: amount })
                });

                const data = await res.json();

                if (data.success) {
                    modalAppliedVoucher = data.code;
                    modalDiscountAmount = data.discount_amount;
                    statusMsg.innerText = `✓ ${data.message}`;
                    statusMsg.className = 'text-[11px] font-bold text-emerald-600 block';
                } else {
                    modalAppliedVoucher = '';
                    modalDiscountAmount = 0;
                    statusMsg.innerText = `✕ ${data.message || 'Voucher tidak valid.'}`;
                    statusMsg.className = 'text-[11px] font-bold text-rose-600 block';
                }
            } catch (e) {
                statusMsg.innerText = 'Gagal mengecek voucher: ' + e.message;
                statusMsg.className = 'text-[11px] font-bold text-rose-600 block';
            } finally {
                btn.disabled = false;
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

        async function processIpaymuPayment() {
            const amount = document.getElementById('custom-ipaymu-amount').value;
            const btn = document.getElementById('btn-process-ipaymu');
            const errDiv = document.getElementById('ipaymu-error-msg');

            errDiv.classList.add('hidden');
            btn.disabled = true;
            btn.innerHTML = '<div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div> <span>Menyiapkan Tagihan...</span>';

            try {
                const response = await fetch('/payment/xenith/create', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        amount: amount,
                        voucher_code: modalAppliedVoucher
                    })
                });

                const data = await response.json();

                if (data.success && data.is_free) {
                    btn.className = 'flex items-center gap-2 px-5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold transition shadow-sm';
                    btn.innerHTML = '<i data-lucide="check-circle-2" class="w-4 h-4"></i> <span>Voucher Berhasil!</span>';
                    if (window.lucide) lucide.createIcons();
                    setTimeout(() => {
                        window.location.href = data.redirect_url || '/admin/dashboard';
                    }, 500);
                } else if (data.success && data.payment_url) {
                    window.location.href = data.payment_url;
                } else {
                    errDiv.innerText = data.error || 'Gagal memproses pembayaran.';
                    errDiv.classList.remove('hidden');
                    btn.disabled = false;
                    btn.innerHTML = '<i data-lucide="external-link" class="w-4 h-4"></i> <span>Bayar Sekarang</span>';
                    if (window.lucide) lucide.createIcons();
                }
            } catch (err) {
                errDiv.innerText = 'Terjadi kesalahan jaringan ke server: ' + err.message;
                errDiv.classList.remove('hidden');
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="external-link" class="w-4 h-4"></i> <span>Bayar Sekarang</span>';
                lucide.createIcons();
            }
        }
    </script>

    <!-- ========================================== -->
    <!--       TOP-UP SALDO POIN ONLINE MODAL       -->
    <!-- ========================================== -->
    <div id="modal-ipaymu-topup" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl p-6 border border-slate-100 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2 text-amber-700 font-bold text-sm">
                    <i data-lucide="credit-card" class="w-5 h-5 text-amber-500"></i>
                    <span>Top-Up Saldo Poin Online</span>
                </div>
                <button onclick="closeIpaymuModal()" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="bg-amber-50/70 border border-amber-100 p-3.5 rounded-xl space-y-1 text-xs">
                <p class="text-slate-500">Metode Pembayaran Online Resmi:</p>
                <p class="font-bold text-slate-900 text-sm">QRIS, VA (BCA, Mandiri, BNI, BRI), E-Wallet & CC</p>
                <p class="text-slate-500 mt-1">Saldo Poin Saat Ini: <strong class="font-mono font-bold text-emerald-700">{{ number_format(Auth::user()->points ?? 0, 0, ',', '.') }} Poin</strong></p>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Pilih Paket Top-Up</label>
                <div class="grid grid-cols-2 gap-2.5 mb-3">
                    <button type="button" onclick="selectIpaymuPackage(100000)" class="pkg-btn border-2 border-amber-500 bg-amber-50/50 p-3 rounded-xl text-left transition cursor-pointer">
                        <p class="text-xs text-amber-700 font-bold">Rp 100.000 (Minimal PRO)</p>
                        <p class="text-sm font-black text-slate-900">100.000 Poin</p>
                    </button>
                    <button type="button" onclick="selectIpaymuPackage(200000)" class="pkg-btn border border-slate-200 p-3 rounded-xl hover:border-amber-500 hover:bg-amber-50/40 text-left transition cursor-pointer">
                        <p class="text-xs text-slate-500 font-medium">Rp 200.000</p>
                        <p class="text-sm font-black text-slate-800">200.000 Poin</p>
                    </button>
                    <button type="button" onclick="selectIpaymuPackage(500000)" class="pkg-btn border border-slate-200 p-3 rounded-xl hover:border-amber-500 hover:bg-amber-50/40 text-left transition cursor-pointer">
                        <p class="text-xs text-slate-500 font-medium">Rp 500.000</p>
                        <p class="text-sm font-black text-slate-800">500.000 Poin</p>
                    </button>
                    <button type="button" onclick="selectIpaymuPackage(1000000)" class="pkg-btn border border-slate-200 p-3 rounded-xl hover:border-amber-500 hover:bg-amber-50/40 text-left transition cursor-pointer">
                        <p class="text-xs text-slate-500 font-medium">Rp 1.000.000</p>
                        <p class="text-sm font-black text-slate-800">1.000.000 Poin</p>
                    </button>
                </div>

                <label for="custom-ipaymu-amount" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nominal Pembayaran (Rp)</label>
                <input
                    type="number"
                    id="custom-ipaymu-amount"
                    min="100000"
                    step="10000"
                    value="100000"
                    class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-slate-800 text-sm font-semibold outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500 transition font-mono"
                />
                <p class="text-[10px] text-slate-400 mt-1">1 Rupiah = 1 Poin (Biaya registrasi: 1.000 Poin / dokumen).</p>
            </div>

            <!-- Voucher Diskon Field in Modal -->
            <div class="bg-emerald-50/70 p-3 rounded-xl border border-emerald-200 space-y-1.5">
                <label class="block text-[11px] font-bold text-emerald-950 uppercase tracking-wider">Kode Voucher Diskon</label>
                <div class="flex gap-2">
                    <input
                        type="text"
                        id="modal-voucher-code"
                        placeholder="Contoh: DISKON50"
                        class="flex-1 px-3 py-1.5 text-xs font-mono font-bold uppercase rounded-lg border border-emerald-300 bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
                    />
                    <button
                        type="button"
                        id="btn-modal-voucher"
                        onclick="applyModalVoucher()"
                        class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-600 text-white rounded-lg text-xs font-bold transition cursor-pointer"
                    >
                        Terapkan
                    </button>
                </div>
                <div id="modal-voucher-status" class="hidden text-[11px] font-bold"></div>
            </div>

            <div id="ipaymu-error-msg" class="hidden bg-rose-50 border border-rose-200 text-rose-700 p-3 rounded-xl text-xs font-bold"></div>

            <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeIpaymuModal()"
                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="btn-process-ipaymu"
                    onclick="processIpaymuPayment()"
                    class="flex items-center gap-2 px-5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer"
                >
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                    <span>Bayar Sekarang</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!--    EXPORT DATA DOKUMEN KE EXCEL MODAL      -->
    <!-- ========================================== -->
    <div id="modal-export-excel" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-emerald-700 to-teal-700 text-white">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 bg-white/15 rounded-xl">
                        <i data-lucide="file-spreadsheet" class="w-5 h-5 text-emerald-100"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold leading-tight">Export Data Dokumen ke Excel (.xlsx)</h3>
                        <p class="text-[11px] text-emerald-100">Pilih rentang waktu dokumen penerjemahan yang ingin diunduh</p>
                    </div>
                </div>
                <button type="button" onclick="closeExportExcelModal()" class="p-1.5 text-emerald-100 hover:text-white hover:bg-white/15 rounded-lg transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="form-export-excel" action="/admin/documents/export-excel" method="GET" class="p-6 space-y-5" onsubmit="return validateExportExcelForm()">
                <!-- Quick Preset Buttons -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider">Pilih Cepat Rentang Waktu</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-preset="this_month" onclick="applyExportPreset('this_month')" class="export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-emerald-500 bg-emerald-50 text-emerald-800 transition cursor-pointer">
                            Bulan Ini
                        </button>
                        <button type="button" data-preset="last_month" onclick="applyExportPreset('last_month')" class="export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:text-emerald-700 transition cursor-pointer">
                            Bulan Lalu
                        </button>
                        <button type="button" data-preset="last_3_months" onclick="applyExportPreset('last_3_months')" class="export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:text-emerald-700 transition cursor-pointer">
                            3 Bulan Terakhir
                        </button>
                        <button type="button" data-preset="this_year" onclick="applyExportPreset('this_year')" class="export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:text-emerald-700 transition cursor-pointer">
                            Tahun Ini
                        </button>
                        <button type="button" data-preset="all" onclick="applyExportPreset('all')" class="export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:text-emerald-700 transition cursor-pointer">
                            Semua Data
                        </button>
                    </div>
                </div>

                <!-- Custom Date Range Inputs -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="export-start-date" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Dari Tanggal</label>
                        <input
                            type="date"
                            id="export-start-date"
                            name="start_date"
                            onchange="onExportDateChanged()"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                        />
                    </div>
                    <div>
                        <label for="export-end-date" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Sampai Tanggal</label>
                        <input
                            type="date"
                            id="export-end-date"
                            name="end_date"
                            onchange="onExportDateChanged()"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition"
                        />
                    </div>
                </div>

                <!-- Filter Basis & Include Archived -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label for="export-date-field" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Berdasarkan</label>
                        <select
                            id="export-date-field"
                            name="date_field"
                            onchange="fetchExportPreviewCount()"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition cursor-pointer"
                        >
                            <option value="document_date" selected>Tanggal Dokumen</option>
                            <option value="created_at">Tanggal Input Sistem</option>
                        </select>
                    </div>
                    <div class="pt-1 sm:pt-5">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                id="export-include-archived"
                                name="include_archived"
                                value="1"
                                onchange="fetchExportPreviewCount()"
                                class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                            />
                            <span class="text-xs font-semibold text-slate-700">Sertakan dokumen diarsipkan</span>
                        </label>
                    </div>
                </div>

                <!-- Live Preview Box -->
                <div id="export-preview-box" class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                    <i data-lucide="info" class="w-4 h-4 text-emerald-600 flex-shrink-0"></i>
                    <span id="export-preview-text">Memeriksa jumlah dokumen pada periode terpilih...</span>
                </div>

                <div id="export-error-msg" class="hidden bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-xs font-bold"></div>

                <!-- Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">
                    <button
                        type="button"
                        onclick="closeExportExcelModal()"
                        class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="btn-download-excel"
                        class="flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed text-white rounded-xl text-xs font-extrabold transition shadow-sm cursor-pointer"
                    >
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Unduh File Excel (.xlsx)</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function formatYmdLocal(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function highlightExportPreset(presetName) {
            document.querySelectorAll('.export-preset-btn').forEach(btn => {
                if (btn.getAttribute('data-preset') === presetName) {
                    btn.className = 'export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-emerald-500 bg-emerald-50 text-emerald-800 transition cursor-pointer';
                } else {
                    btn.className = 'export-preset-btn px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-600 hover:border-emerald-400 hover:text-emerald-700 transition cursor-pointer';
                }
            });
        }

        function applyExportPreset(preset) {
            const startInput = document.getElementById('export-start-date');
            const endInput = document.getElementById('export-end-date');
            const now = new Date();

            if (preset === 'this_month') {
                startInput.value = formatYmdLocal(new Date(now.getFullYear(), now.getMonth(), 1));
                endInput.value = formatYmdLocal(now);
            } else if (preset === 'last_month') {
                startInput.value = formatYmdLocal(new Date(now.getFullYear(), now.getMonth() - 1, 1));
                endInput.value = formatYmdLocal(new Date(now.getFullYear(), now.getMonth(), 0));
            } else if (preset === 'last_3_months') {
                const threeMonthsAgo = new Date(now.getFullYear(), now.getMonth() - 3, now.getDate());
                startInput.value = formatYmdLocal(threeMonthsAgo);
                endInput.value = formatYmdLocal(now);
            } else if (preset === 'this_year') {
                startInput.value = formatYmdLocal(new Date(now.getFullYear(), 0, 1));
                endInput.value = formatYmdLocal(now);
            } else {
                startInput.value = '';
                endInput.value = '';
            }

            highlightExportPreset(preset);
            fetchExportPreviewCount();
        }

        function onExportDateChanged() {
            highlightExportPreset('custom');
            fetchExportPreviewCount();
        }

        function openExportExcelModal() {
            const modal = document.getElementById('modal-export-excel');
            if (!modal) return;
            modal.classList.remove('hidden');
            applyExportPreset('this_month');
            if (window.lucide) lucide.createIcons();
        }

        function closeExportExcelModal() {
            const modal = document.getElementById('modal-export-excel');
            if (modal) modal.classList.add('hidden');
        }

        async function fetchExportPreviewCount() {
            const start = document.getElementById('export-start-date').value;
            const end = document.getElementById('export-end-date').value;
            const dateField = document.getElementById('export-date-field').value;
            const includeArchived = document.getElementById('export-include-archived').checked ? '1' : '0';
            const previewBox = document.getElementById('export-preview-box');
            const previewText = document.getElementById('export-preview-text');
            const errorBox = document.getElementById('export-error-msg');
            const downloadBtn = document.getElementById('btn-download-excel');

            errorBox.classList.add('hidden');

            if (start && end && end < start) {
                errorBox.innerText = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                errorBox.classList.remove('hidden');
                downloadBtn.disabled = true;
                return;
            }

            previewBox.className = 'bg-slate-50 border border-slate-200 text-slate-600 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5';
            previewText.innerText = 'Memeriksa jumlah dokumen pada rentang tanggal terpilih...';

            try {
                const params = new URLSearchParams({
                    preview: '1',
                    date_field: dateField,
                    include_archived: includeArchived,
                });
                if (start) params.append('start_date', start);
                if (end) params.append('end_date', end);

                const res = await fetch('/admin/documents/export-excel?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (data.success) {
                    if (data.count > 0) {
                        previewBox.className = 'bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5';
                        previewText.innerHTML = `Ditemukan <strong class="font-black text-emerald-700">${data.count} dokumen</strong> pada periode <strong>${data.period_label}</strong> (${data.date_field_label}). Siap diunduh ke Excel (.xlsx).`;
                        downloadBtn.disabled = false;
                    } else {
                        previewBox.className = 'bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5';
                        previewText.innerHTML = `Tidak ada dokumen ditemukan pada periode <strong>${data.period_label}</strong>. Ubah rentang tanggal atau pilih <strong>Semua Data</strong>.`;
                        downloadBtn.disabled = true;
                    }
                } else {
                    downloadBtn.disabled = false;
                }
            } catch (err) {
                previewBox.className = 'bg-slate-50 border border-slate-200 text-slate-600 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5';
                previewText.innerText = 'Klik Unduh File Excel (.xlsx) untuk mengekspor dokumen sesuai rentang waktu.';
                downloadBtn.disabled = false;
            }
        }

        function validateExportExcelForm() {
            const start = document.getElementById('export-start-date').value;
            const end = document.getElementById('export-end-date').value;
            const errorBox = document.getElementById('export-error-msg');
            if (start && end && end < start) {
                errorBox.innerText = 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                errorBox.classList.remove('hidden');
                return false;
            }
            errorBox.classList.add('hidden');
            setTimeout(() => closeExportExcelModal(), 800);
            return true;
        }
    </script>
        </div>
    </div>
@endif

@if(Auth::check() && !Auth::user()->hasTwoFactorEnabled())
    <!-- ========================================== -->
    <!--  POPUP WAJIB AKTIVASI 2FA GOOGLE AUTH      -->
    <!-- ========================================== -->
    <div id="modal-mandatory-2fa" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[60] flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-blue-200 overflow-hidden animate-in fade-in zoom-in-95 duration-200">
            <div class="bg-gradient-to-r from-blue-700 via-blue-800 to-slate-900 p-6 text-white relative">
                <button
                    type="button"
                    onclick="closeMandatory2faModal()"
                    class="absolute top-4 right-4 p-1.5 text-blue-200 hover:text-white hover:bg-white/10 rounded-lg transition cursor-pointer"
                    title="Tutup sementara"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center mb-3">
                    <i data-lucide="shield-alert" class="w-7 h-7 text-amber-300"></i>
                </div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/40 text-amber-200 text-[10px] font-black uppercase tracking-wider mb-1.5">
                    Keamanan Akun Wajib
                </span>
                <h3 class="text-xl font-extrabold tracking-tight leading-snug">
                    Aktifkan 2FA Google Authenticator
                </h3>
                <p class="text-xs text-blue-100 mt-1.5 leading-relaxed">
                    Demi keamanan sertifikat dan akun resmi IPPTI Anda, setiap member <strong>wajib mengaktifkan OTP 2FA</strong> menggunakan aplikasi Google Authenticator.
                </p>
            </div>

            <div class="p-6 space-y-4">
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-2.5 text-xs text-slate-700">
                    <p class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">3 Langkah Mudah Aktivasi:</p>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">1</span>
                        <p>Buka aplikasi <strong>Google Authenticator</strong> (atau Authy) di HP Anda.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">2</span>
                        <p>Klik tombol di bawah untuk membuka halaman <strong>Profil &amp; Layanan</strong> lalu pindai <strong>QR Code 2FA</strong>.</p>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-blue-600 text-white font-bold text-[10px] flex items-center justify-center flex-shrink-0 mt-0.5">3</span>
                        <p>Masukkan <strong>6-digit kode</strong> dari Google Authenticator dan klik <strong>Simpan Pengaturan 2FA</strong>.</p>
                    </div>
                </div>

                <div class="flex flex-col gap-2.5 pt-1">
                    <a
                        href="/admin/profile?setup_2fa=1#security-2fa"
                        class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-extrabold text-xs text-center shadow-md transition flex items-center justify-center gap-2"
                    >
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Aktifkan 2FA Google Authenticator Sekarang</span>
                    </a>
                    <button
                        type="button"
                        onclick="closeMandatory2faModal()"
                        class="w-full py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold text-xs transition cursor-pointer"
                    >
                        Ingatkan Saya Nanti
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script>
        function closeMandatory2faModal() {
            const modal = document.getElementById('modal-mandatory-2fa');
            if (modal) modal.classList.add('hidden');
        }
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) lucide.createIcons();
        });
    </script>
@endif
@endsection
