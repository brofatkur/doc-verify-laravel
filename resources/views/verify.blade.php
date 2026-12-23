<!DOCTYPE html>
@php
    $tglSkId = '';
    $tglSkEn = '';
    $tglSkZh = '';
    $tglSkAr = '';
    $tglSkDe = '';
    $tglSkPt = '';
    $effectiveNoSk = '';
    if (isset($document) && $document && isset($document->translator) && $document->translator) {
        $effectiveNoSk = $document->translator->effective_no_sk;
        $rawTgl = trim($document->translator->effective_tgl_sk);
        if (!empty($rawTgl)) {
            try {
                if (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawTgl)) {
                    $carbonDate = \Carbon\Carbon::parse($rawTgl);
                    $tglSkId = $carbonDate->translatedFormat('d F Y');
                    $tglSkEn = $carbonDate->format('F d, Y');
                    $tglSkZh = $carbonDate->format('Y-m-d');
                    $tglSkAr = $carbonDate->format('Y-m-d');
                    $tglSkDe = $carbonDate->format('d.m.Y');
                    $tglSkPt = $carbonDate->format('d/m/Y');
                } else {
                    $tglSkId = $tglSkEn = $tglSkZh = $tglSkAr = $tglSkDe = $tglSkPt = $rawTgl;
                }
            } catch (\Throwable $e) {
                $tglSkId = $tglSkEn = $tglSkZh = $tglSkAr = $tglSkDe = $tglSkPt = $rawTgl;
            }
        }
    }
@endphp
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DocVerify IPPTI - E-Certificate Hasil Verifikasi Dokumen</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- html2canvas and jsPDF for 100% Guaranteed Single-Page A4 PDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" crossorigin="anonymous"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['"Space Mono"', 'monospace'],
                    },
                    colors: {
                        brandBlue: '#1E3A8A',
                        brandGold: '#F59E0B',
                        brandGreen: '#16A34A',
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: "Plus Jakarta Sans", sans-serif;
        }
        .dir-ltr { direction: ltr !important; }

        /* Guilloche Certificate Border Styling */
        .guilloche-border {
            border: 10px double #1E3A8A;
            box-shadow: inset 0 0 0 2px #F59E0B;
            position: relative;
        }

        .is-exporting-pdf .mobile-cert-header {
            display: none !important;
        }
        .is-exporting-pdf .desktop-cert-header {
            display: flex !important;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 4mm !important;
            }
            body {
                background: white !important;
                color: #0f172a !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
            #body-layout {
                padding: 0 !important;
                background: white !important;
                display: block !important;
            }
            .max-w-2xl {
                max-width: 100% !important;
                margin: 0 !important;
                box-shadow: none !important;
            }
            .mobile-cert-header {
                display: none !important;
            }
            .desktop-cert-header {
                display: flex !important;
            }
        }
    </style>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="/js/language-directions-i18n.js?v=20261223"></script>
</head>
<body id="body-layout" class="bg-slate-100 text-slate-900 min-h-screen flex flex-col items-center justify-between p-3 sm:p-6 selection:bg-emerald-500 selection:text-slate-950">

    @if(!$document)
        <!-- Document Not Found Container -->
        <div class="max-w-md w-full bg-white rounded-2xl shadow-xl overflow-hidden text-center p-8 border border-gray-200 my-auto">
            <div class="w-20 h-20 bg-rose-50 rounded-full flex items-center justify-center mx-auto mb-6 shadow-inner">
                <i data-lucide="x-circle" class="w-10 h-10 text-rose-600"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">Dokumen Tidak Ditemukan</h1>
            <p class="text-gray-500 mb-6 leading-relaxed text-sm">
                Kami tidak dapat memverifikasi dokumen ini. Kode QR mungkin tidak valid, telah dicabut, atau dokumen belum terdaftar di sistem kami.
            </p>
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-6">
                <p class="text-sm font-mono text-gray-500">ID Dokumen: {{ $documentId }}</p>
            </div>
            <a href="/" class="inline-flex items-center justify-center w-full px-6 py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-medium transition-colors duration-200">
                Kembali ke Beranda
            </a>
        </div>
    @else
        <!-- Top Web Header (no-print) -->
        <div class="w-full max-w-[760px] mb-4 text-center pt-2 no-print flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="inline-flex items-center gap-3">
                <a href="https://ippti.or.id" target="_blank" class="cursor-pointer">
                    <img src="/ippti-logo.jpg" alt="IPPTI Logo" class="h-10 w-auto rounded-lg bg-white p-1 border border-slate-200 shadow-xs" />
                </a>
                <div class="text-left">
                    <a href="/" class="text-lg font-black text-[#1E3A8A] tracking-tight hover:underline">DocVerify IPPTI</a>
                    <p id="sub-header-portal" class="text-[11px] text-slate-500 font-medium">Portal Verifikasi Resmi Terjemahan Tersumpah</p>
                </div>
            </div>

            <!-- Language Switcher Bar -->
            <div class="flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-slate-200 shadow-xs">
                <i data-lucide="globe" class="w-3.5 h-3.5 text-slate-400"></i>
                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Bahasa:</span>
                <div class="flex bg-slate-100 p-0.5 rounded-lg border border-slate-200 dir-ltr" dir="ltr">
                    <button onclick="changeLanguage('id')" id="lang-id" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900">ID</button>
                    <button onclick="changeLanguage('en')" id="lang-en" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900">EN</button>
                    <button onclick="changeLanguage('zh')" id="lang-zh" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900">ZH</button>
                    <button onclick="changeLanguage('ar')" id="lang-ar" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900">AR</button>
                    <button onclick="changeLanguage('de')" id="lang-de" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900">DE</button>
                    <button onclick="changeLanguage('pt')" id="lang-pt" class="px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900">PT</button>
                </div>
            </div>
        </div>

        <!-- E-Certificate Card Container (Official Professional Executive A4 Template) -->
        <div class="w-full max-w-[760px] mb-6">
            <div id="pdf-card" class="bg-white p-5 sm:p-6 rounded-2xl guilloche-border relative shadow-2xl overflow-hidden font-sans text-slate-800 w-full max-w-[760px] mx-auto">
                
                <!-- Watermark Background Logo -->
                <div class="absolute inset-0 flex items-center justify-center opacity-[0.035] pointer-events-none z-0">
                    <img src="/ippti-logo.jpg" alt="Watermark" class="w-80 h-auto grayscale" />
                </div>

                <div class="relative z-10 space-y-3">

                    <!-- Mobile Header Layout (< 640px): Simpler layout with large centered green checkmark icon when valid -->
                    <div class="sm:hidden border-b-2 border-[#1E3A8A]/20 pb-4 text-center space-y-3 mobile-cert-header">
                        <!-- Top Organization Header -->
                        <div class="flex items-center justify-center gap-2">
                            <img src="/ippti-logo.jpg" alt="IPPTI Logo" class="h-10 w-auto object-contain flex-shrink-0" />
                            <p class="text-[9px] font-extrabold text-[#1E3A8A] uppercase tracking-wide max-w-[210px] leading-tight text-left" id="cert-header-org-mobile">
                                IKATAN PENERJEMAH DAN PENGALIH BAHASA TERSUMPAH DI INDONESIA
                            </p>
                        </div>

                        <!-- Center Section with Large Centered Green Checkmark Icon -->
                        <div class="flex flex-col items-center justify-center space-y-2 pt-1">
                            <!-- Large Green Centered Checkmark Badge -->
                            <div id="cert-status-badge-mobile" class="w-16 h-16 bg-[#16A34A] text-white rounded-full flex items-center justify-center shadow-md ring-4 ring-emerald-100 flex-shrink-0">
                                <i id="cert-badge-icon-mobile" data-lucide="check-circle-2" class="w-10 h-10 stroke-[2.5]"></i>
                            </div>

                            <!-- Centered Certificate Title & Certificate ID -->
                            <div class="space-y-0.5">
                                <h1 class="text-lg font-black text-[#1E3A8A] tracking-tight leading-none" id="cert-title-mobile">E-CERTIFICATE</h1>
                                <p class="text-xs font-black text-[#F59E0B] tracking-wider uppercase mt-0.5" id="cert-subtitle-mobile">HASIL VERIFIKASI</p>
                                <div class="inline-flex items-center gap-1 bg-slate-100 border border-slate-200 px-3 py-1 rounded-full mt-1.5">
                                    <span class="text-[10px] font-bold font-mono text-slate-600 notranslate" translate="no">Certificate ID: <strong class="text-slate-900 font-extrabold">{{ $document->document_id }}</strong></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop Header Layout (>= 640px): Exact 2-Column Certificate Header -->
                    <div class="hidden sm:flex flex-row justify-between items-center gap-4 border-b-2 border-[#1E3A8A]/20 pb-3 desktop-cert-header">
                        <!-- Left Single Logo & Organization Name -->
                        <div class="flex items-center gap-3 text-left">
                            <img src="/ippti-logo.jpg" alt="IPPTI Logo" class="h-14 w-auto object-contain flex-shrink-0" style="height: 54px; max-height: 54px; width: auto;" />
                            <p class="text-[9px] font-extrabold text-[#1E3A8A] uppercase tracking-wide max-w-[220px] leading-tight" id="cert-header-org">
                                IKATAN PENERJEMAH DAN PENGALIH BAHASA TERSUMPAH DI INDONESIA
                            </p>
                        </div>

                        <!-- Right Certificate Title, Certificate ID & Status Badge -->
                        <div class="flex items-start gap-3 text-right">
                            <div>
                                <h1 class="text-lg font-black text-[#1E3A8A] tracking-tight leading-none" id="cert-title">E-CERTIFICATE</h1>
                                <p class="text-xs font-black text-[#F59E0B] tracking-wider uppercase mt-0.5" id="cert-subtitle">HASIL VERIFIKASI</p>
                                <p class="text-[10px] font-bold font-mono text-slate-600 mt-1 notranslate" translate="no">Certificate ID: <strong class="text-slate-900 font-extrabold">{{ $document->document_id }}</strong></p>
                            </div>

                            <!-- Verified Square Badge (Compact & Elegant) -->
                            <div id="cert-status-badge" class="w-9 h-9 bg-[#16A34A] text-white rounded-lg flex flex-col items-center justify-center flex-shrink-0 shadow-xs">
                                <i id="cert-badge-icon" data-lucide="check-circle-2" class="w-4.5 h-4.5 stroke-[2.5]"></i>
                                <span id="cert-badge-text" class="text-[7px] font-black tracking-wider uppercase mt-0.5">VERIFIED</span>
                            </div>
                        </div>
                    </div>

                    <!-- Compact Verification Notice Banner Section -->
                    <div id="cert-notice-box" class="flex items-center gap-3 p-2 px-3 text-left bg-emerald-50/70 rounded-lg border border-emerald-200/90">
                        <div id="cert-notice-icon-bg" class="w-8 h-8 bg-[#16A34A] text-white rounded-lg flex items-center justify-center flex-shrink-0 shadow-xs">
                            <i id="cert-notice-icon" data-lucide="shield-check" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="font-black text-xs text-[#16A34A] uppercase tracking-wide leading-tight" id="cert-notice-title">DOKUMEN TELAH DIVERIFIKASI</h3>
                            <p class="text-[10px] text-slate-600 font-medium leading-normal mt-0.5" id="cert-notice-desc">
                                Dokumen terjemahan ini telah berhasil diverifikasi melalui sistem resmi IPPTI dan dinyatakan sebagai dokumen terjemahan tersumpah yang sah sesuai data registrasi.
                            </p>
                        </div>
                    </div>

                    <!-- DATA VERIFIKASI Section Box (Disciplined 2-Column Alignment) -->
                    <div class="border border-slate-300 rounded-xl p-3 px-3.5 bg-white/90 space-y-2">
                        <!-- Taller & Wider Blue Badge (Prevents Any Truncation in PDF) -->
                        <div class="inline-block bg-[#1E3A8A] text-white px-4 py-1.5 rounded-md text-[10px] font-black uppercase tracking-wider shadow-xs leading-none" style="min-height: 24px; padding: 4px 14px; font-size: 10px; font-weight: 900;" id="cert-data-title">
                            DATA VERIFIKASI
                        </div>

                        <div class="divide-y divide-slate-100 text-[11px] pt-0.5">
                            <div class="py-1.5 flex items-center justify-between">
                                <span class="font-semibold text-slate-600" id="cert-label-reg-no">Nomor Registrasi</span>
                                <span class="font-black font-mono text-slate-900 text-xs notranslate leading-snug" translate="no">{{ $document->registration_number }}</span>
                            </div>

                            <div class="py-1.5 flex items-center justify-between">
                                <span class="font-semibold text-slate-600" id="cert-label-doc-id">ID Dokumen</span>
                                <span class="font-black font-mono text-slate-900 text-xs notranslate leading-snug" translate="no">{{ $document->document_id }}</span>
                            </div>

                            <div class="py-1.5 flex items-center justify-between">
                                <span class="font-semibold text-slate-600" id="cert-label-status">Status Verifikasi</span>
                                <div class="flex items-center gap-1">
                                    <span class="font-extrabold uppercase text-[11px] text-[#16A34A] leading-snug" id="cert-value-status">VERIFIED</span>
                                    <i id="cert-status-check" data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#16A34A]"></i>
                                </div>
                            </div>

                            <div class="py-1.5 flex items-center justify-between">
                                <span class="font-semibold text-slate-600" id="cert-label-trans-date">Tanggal Terjemah</span>
                                <span class="font-bold text-slate-900 notranslate leading-snug" translate="no" id="cert-value-trans-date">
                                    {{ \Carbon\Carbon::parse($document->document_date)->translatedFormat('d F Y') }}
                                </span>
                            </div>

                            <div class="py-1.5 flex items-start justify-between gap-4">
                                <span class="font-semibold text-slate-600 flex-shrink-0" id="cert-label-doc-type">Jenis Dokumen</span>
                                @php
                                    $docType = $document->document_type;
                                    $primaryType = $docType;
                                    $secondaryType = '';
                                    if (preg_match('/^(.*?)\s*\((.*?)\)$/', $docType, $matches)) {
                                        $primaryType = trim($matches[1]);
                                        $secondaryType = '(' . trim($matches[2]) . ')';
                                    }
                                @endphp
                                <div class="text-right">
                                    <span class="font-extrabold text-slate-900 text-xs leading-snug block">{{ $primaryType }}</span>
                                    @if($secondaryType)
                                        <span class="text-[10px] text-slate-500 font-medium italic leading-snug block">{{ $secondaryType }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="py-1.5 flex items-center justify-between">
                                <span class="font-semibold text-slate-600" id="cert-label-lang-pair">Pasangan Bahasa</span>
                                <span class="font-extrabold text-slate-900 notranslate leading-snug" translate="no" id="cert-value-lang-pair">{{ $document->language_pair }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- NAMA DI DOKUMEN (DISAMARKAN) Section Box (Compact Sizing) -->
                    <div class="border border-slate-300 rounded-xl p-2.5 px-3.5 bg-slate-50/70 space-y-1.5">
                        <div class="inline-block bg-[#1E3A8A] text-white px-4 py-1.5 rounded-md text-[10px] font-black uppercase tracking-wider shadow-xs leading-none" style="min-height: 24px; padding: 4px 14px; font-size: 10px; font-weight: 900;" id="cert-label-masked-name">
                            NAMA DI DOKUMEN (DISAMARKAN)
                        </div>
                        @php
                            $masked = '';
                            if ($document->client_name) {
                                $masked = implode(" ", array_map(function($word) {
                                    if (strlen($word) <= 1) return $word;
                                    return $word[0] . str_repeat("*", strlen($word) - 1);
                                }, explode(" ", $document->client_name)));
                            }
                        @endphp
                        <p class="text-sm font-black font-mono tracking-widest text-slate-900 text-center uppercase py-0.5 leading-snug notranslate" translate="no">{{ $masked }}</p>
                    </div>

                    <!-- PENERJEMAH TERSUMPAH & QR CODE Section Box -->
                    <div class="border border-slate-300 rounded-xl p-3 px-3.5 bg-white/90 space-y-2">
                        <div class="inline-block bg-[#1E3A8A] text-white px-4 py-1.5 rounded-md text-[10px] font-black uppercase tracking-wider shadow-xs leading-none" style="min-height: 24px; padding: 4px 14px; font-size: 10px; font-weight: 900;" id="cert-label-translator-title">
                            PENERJEMAH TERSUMPAH
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center pt-0.5">
                            <!-- Left Translator Info (2 columns) -->
                            <div class="sm:col-span-2 space-y-1.5 border-b sm:border-b-0 sm:border-r border-slate-200 pb-3 sm:pb-0 sm:pr-3">
                                <div class="flex items-center gap-3">
                                    <!-- Verified Emerald Checkmark Badge -->
                                    <div class="rounded-full flex items-center justify-center flex-shrink-0 border-2 border-emerald-600 shadow-sm" style="width: 56px; height: 56px; min-width: 56px; min-height: 56px; max-width: 56px; max-height: 56px; background: linear-gradient(135deg, #16A34A 0%, #15803D 100%);">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" style="width: 28px; height: 28px;">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </div>

                                    <div class="space-y-0.5">
                                        <h4 class="text-xs sm:text-sm font-extrabold text-slate-950 leading-snug notranslate" translate="no">{{ $document->translator->name }}</h4>
                                        <p class="text-[10.5px] font-bold text-slate-700 leading-snug" id="cert-value-translator-service">Penerjemah Tersumpah Bahasa {{ $document->translator->language_services ?: $document->language_pair }}</p>
                                        <p class="text-[10px] font-bold text-slate-600 font-mono leading-snug notranslate" translate="no" id="cert-value-member-no">No. Anggota IPPTI: {{ $document->translator->sk_number }}</p>
                                    </div>
                                </div>
                                <p class="text-[9.5px] text-slate-500 font-medium leading-normal border-t border-slate-100 pt-1.5" id="cert-value-decree">
                                    SK Menteri Hukum Republik Indonesia: {{ $effectiveNoSk }} {{ $tglSkId ? 'tanggal ' . $tglSkId : '' }}
                                </p>
                            </div>

                            <!-- Right QR Code Box -->
                            <div class="sm:col-span-1 flex flex-col items-center justify-center text-center space-y-1">
                                <span class="text-[8px] font-black text-[#1E3A8A] uppercase tracking-wider block" id="cert-qr-title">VERIFIKASI KEASLIAN</span>
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data={{ urlencode(url('/verify/' . $document->document_id)) }}" alt="QR" class="w-20 h-20 bg-white p-0.5 rounded-lg border border-slate-300 shadow-xs" />
                                <span class="text-[7.5px] text-slate-500 font-medium leading-tight max-w-[110px]" id="cert-qr-caption">Scan QR untuk memeriksa keaslian sertifikat</span>
                                <span class="text-[8px] font-bold font-mono text-slate-700 block mt-0.5">ID: {{ $document->document_id }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Verification Time Sub-Box (Clean Single Full-Width Sub-Box) -->
                    <div class="border border-slate-300 rounded-xl p-2.5 flex items-center justify-center gap-3 bg-slate-50/70">
                        <div class="w-7 h-7 rounded-lg bg-slate-900 text-amber-400 flex items-center justify-center flex-shrink-0 shadow-xs">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[9px] font-extrabold text-slate-500 uppercase tracking-wider" id="cert-label-ver-time">WAKTU VERIFIKASI:</span>
                            <span class="text-xs font-black font-mono text-slate-900" id="cert-verify-time">{{ now()->translatedFormat('d F Y') }} • {{ now()->format('H:i') }} WIB</span>
                        </div>
                    </div>

                    <!-- Slim Green Bottom Status Bar -->
                    <div id="cert-status-banner-bar" class="bg-[#16A34A] text-white p-2 rounded-lg flex flex-row items-center justify-between gap-2 shadow-xs">
                        <div class="flex items-center gap-1.5">
                            <i id="cert-banner-check-icon" data-lucide="check-circle-2" class="w-4 h-4 text-white"></i>
                            <span class="text-xs font-black tracking-widest uppercase" id="cert-banner-status-text">VERIFIED</span>
                        </div>
                        <p class="text-[9.5px] text-emerald-100 font-semibold tracking-wide text-right" id="cert-banner-status-desc">
                            This translated document has been officially verified by IPPTI Verification System.
                        </p>
                    </div>

                    <!-- Disclaimer Resmi Section -->
                    <div class="space-y-0.5 relative pt-1">
                        <h5 class="text-[10.5px] font-black text-slate-900 uppercase tracking-wider" id="cert-disclaimer-title">DISCLAIMER RESMI</h5>
                        <p class="text-[10px] text-slate-600 leading-relaxed font-medium text-justify max-w-[620px]" id="cert-disclaimer-text">
                            Sertifikat elektronik ini hanya menyatakan bahwa data dokumen terjemahan telah diverifikasi pada sistem IPPTI. Keabsahan hukum dokumen fisik tetap mengacu pada cap basah, tanda tangan penerjemah tersumpah, dan ketentuan peraturan perundang-undangan yang berlaku.
                        </p>

                        <!-- Hologram Stamp Watermark Bottom-Right -->
                        <div class="absolute right-0 bottom-0 opacity-85 pointer-events-none">
                            <div class="w-13 h-13 rounded-full border-2 border-slate-300 bg-gradient-to-tr from-amber-100 via-emerald-100 to-blue-100 flex items-center justify-center shadow-xs">
                                <span class="text-[8.5px] font-black text-[#1E3A8A] tracking-wider">IPPTI</span>
                            </div>
                        </div>
                    </div>

                    <!-- Clean Single-Line Footer Bar -->
                    <div class="pt-2 border-t-2 border-[#1E3A8A]/20 flex flex-row items-center justify-between gap-3 text-[9px] text-slate-600">
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-[#1E3A8A] text-[9px] leading-tight" id="cert-footer-org-bottom">
                                IPPTI — Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia
                            </span>
                        </div>
                        <div class="flex items-center gap-2 font-semibold text-[9px] text-slate-600 flex-shrink-0 dir-ltr" dir="ltr">
                            <span>ippti.or.id</span>
                            <span class="text-slate-300">•</span>
                            <span>info@ippti.or.id</span>
                            <span class="text-slate-300">•</span>
                            <span>+62 811 8117 0118</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Action Buttons (no-print) -->
        <div class="flex flex-col sm:flex-row gap-4 w-full max-w-[760px] no-print mb-8">
            <button id="btn-download-pdf" onclick="downloadPDF()" class="flex-1 flex items-center justify-center gap-2 py-3.5 px-6 bg-emerald-600 hover:bg-emerald-500 text-white rounded-2xl text-sm font-bold transition shadow-md hover:shadow-lg cursor-pointer active:scale-[0.98]">
                <i data-lucide="download" class="w-4.5 h-4.5 text-white"></i>
                <span>Download E-Sertifikat PDF (A4)</span>
            </button>
            <a href="/" class="flex-1 flex items-center justify-center gap-2 py-3.5 px-6 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl text-sm font-bold transition shadow-md cursor-pointer active:scale-[0.98]">
                <i data-lucide="search" class="w-4.5 h-4.5 text-slate-400"></i>
                <span>Verifikasi Dokumen Lain</span>
            </a>
        </div>
    @endif

    <!-- Bottom Copyright Credit -->
    <div class="text-center text-[10px] text-slate-400 uppercase tracking-widest space-y-1 py-4 no-print">
        <p>&copy; {{ date('Y') }} IPPTI (Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia). Seluruh Hak Cipta Dilindungi.</p>
        <p id="label-bottom-credit" class="font-semibold text-slate-400"></p>
    </div>

    <script>
        lucide.createIcons();

        const dateId = "{{ $document ? \Carbon\Carbon::parse($document->document_date)->translatedFormat('d F Y') : '' }}";
        const dateEn = "{{ $document ? \Carbon\Carbon::parse($document->document_date)->format('F d, Y') : '' }}";
        const dateDe = "{{ $document ? \Carbon\Carbon::parse($document->document_date)->format('d.m.Y') : '' }}";
        const datePt = "{{ $document ? \Carbon\Carbon::parse($document->document_date)->format('d/m/Y') : '' }}";
        const rawDocLangPair = "{{ $document ? $document->language_pair : '' }}";
        const rawTranslatorServices = "{{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}";
        const memberNo = "{{ $document ? $document->translator->sk_number : '' }}";
        const isArchived = {{ ($document && $document->trashed()) ? 'true' : 'false' }};

        const certTranslations = {
            id: {
                cert_title: "E-CERTIFICATE",
                cert_subtitle: "HASIL VERIFIKASI",
                cert_desc: "DOKUMEN TERJEMAHAN TERSUMPAH",
                badge_verified: "VERIFIED",
                badge_cancelled: "REVOKED",
                notice_title: isArchived ? "DOKUMEN TELAH DIBATALKAN" : "DOKUMEN TELAH DIVERIFIKASI",
                notice_desc: isArchived 
                    ? "Dokumen terjemahan ini telah dicabut/dibatalkan oleh penerjemah yang bersangkutan dan tidak lagi berlaku."
                    : "Dokumen terjemahan ini telah berhasil diverifikasi melalui sistem resmi IPPTI dan dinyatakan sebagai dokumen terjemahan tersumpah yang sah sesuai data registrasi.",
                data_title: "DATA VERIFIKASI",
                reg_no: "Nomor Registrasi",
                doc_id: "ID Dokumen",
                status: "Status Verifikasi",
                status_val: isArchived ? "Dibatalkan / Revoked" : "VERIFIED",
                trans_date: "Tanggal Terjemah",
                doc_type: "Jenis Dokumen",
                lang_pair: "Pasangan Bahasa",
                masked_name: "NAMA DI DOKUMEN (DISAMARKAN)",
                translator_title: "PENERJEMAH TERSUMPAH",
                member_no: "No. Anggota IPPTI: " + memberNo,
                translator_service: "Penerjemah Tersumpah Bahasa {{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}",
                decree_text: "SK Menteri Hukum Republik Indonesia: {{ $effectiveNoSk }} {{ $tglSkId ? 'tanggal ' . $tglSkId : '' }}",
                qr_title: "VERIFIKASI KEASLIAN",
                qr_caption: "Scan QR untuk memeriksa keaslian sertifikat",
                ver_time_label: "WAKTU VERIFIKASI:",
                verify_time: "{{ now()->translatedFormat('d F Y') }} • {{ now()->format('H:i') }} WIB",
                banner_desc: "This translated document has been officially verified by IPPTI Verification System.",
                disclaimer_title: "DISCLAIMER RESMI",
                disclaimer_text: "Sertifikat elektronik ini hanya menyatakan bahwa data dokumen terjemahan telah diverifikasi pada sistem IPPTI. Keabsahan hukum dokumen fisik tetap mengacu pada cap basah, tanda tangan penerjemah tersumpah, dan ketentuan peraturan perundang-undangan yang berlaku.",
                footer_org: "IKATAN PENERJEMAH DAN PENGALIH BAHASA TERSUMPAH DI INDONESIA",
                footer_org_bottom: "IPPTI — Ikatan Penerjemah dan Pengalih Bahasa Tersumpah di Indonesia",
                bottom_credit: isArchived ? "STATUS DOKUMEN: DIBATALKAN" : "DIVERIFIKASI SECARA ELEKTRONIK & KRIPTOGRAFIS",
                sub_portal: "Portal Verifikasi Resmi Terjemahan Tersumpah",
            },
            en: {
                cert_title: "E-CERTIFICATE",
                cert_subtitle: "VERIFICATION RESULT",
                cert_desc: "SWORN TRANSLATED DOCUMENT",
                badge_verified: "VERIFIED",
                badge_cancelled: "REVOKED",
                notice_title: isArchived ? "DOCUMENT REVOKED / CANCELLED" : "DOCUMENT OFFICIALLY VERIFIED",
                notice_desc: isArchived 
                    ? "This document translation registration has been revoked or cancelled by the translator and is no longer valid."
                    : "This translated document has been successfully verified through the official IPPTI system and declared as a valid sworn translation according to registry data.",
                data_title: "VERIFICATION DATA",
                reg_no: "Registration Number",
                doc_id: "Document ID",
                status: "Verification Status",
                status_val: isArchived ? "Revoked / Cancelled" : "VERIFIED",
                trans_date: "Translation Date",
                doc_type: "Document Type",
                lang_pair: "Language Pair",
                masked_name: "NAME ON DOCUMENT (MASKED)",
                translator_title: "SWORN TRANSLATOR",
                member_no: "IPPTI Member ID: " + memberNo,
                translator_service: "Sworn Translator for {{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}",
                decree_text: "Ministry of Law of the Republic of Indonesia Decree: {{ $effectiveNoSk }} {{ $tglSkEn ? 'dated ' . $tglSkEn : '' }}",
                qr_title: "AUTHENTICITY VERIFICATION",
                qr_caption: "Scan QR to verify certificate authenticity",
                ver_time_label: "VERIFICATION TIME:",
                verify_time: "{{ now()->format('d F Y') }} • {{ now()->format('H:i') }} UTC+7",
                banner_desc: "This translated document has been officially verified by IPPTI Verification System.",
                disclaimer_title: "OFFICIAL DISCLAIMER",
                disclaimer_text: "This e-certificate confirms that translation document data has been verified in the IPPTI system. Legal validity of physical documents relies on the wet stamp, sworn translator signature, and applicable laws.",
                footer_org: "ASSOCIATION OF SWORN TRANSLATORS AND INTERPRETERS IN INDONESIA",
                footer_org_bottom: "IPPTI — Association of Sworn Translators and Interpreters in Indonesia",
                bottom_credit: isArchived ? "DOCUMENT STATUS: REVOKED" : "ELECTRONICALLY & CRYPTOGRAPHICALLY VERIFIED",
                sub_portal: "Official Sworn Translation Verification Portal",
            },
            zh: {
                cert_title: "电子证书 (E-CERTIFICATE)",
                cert_subtitle: "验证结果",
                cert_desc: "宣誓翻译文件",
                badge_verified: "VERIFIED",
                badge_cancelled: "REVOKED",
                notice_title: isArchived ? "文件已被撤销 / 取消" : "文件已正式通过验证",
                notice_desc: isArchived 
                    ? "此文件的翻译注册已被相关翻译员撤销或取消，不再有效。"
                    : "此翻译文件已通过 IPPTI 官方系统成功验证，根据注册数据声明为有效的宣誓翻译文件。",
                data_title: "验证数据",
                reg_no: "注册号",
                doc_id: "文件 ID",
                status: "验证状态",
                status_val: isArchived ? "已取消 / Revoked" : "VERIFIED",
                trans_date: "翻译日期",
                doc_type: "文件类型",
                lang_pair: "语言对",
                masked_name: "文件姓名（已遮蔽）",
                translator_title: "宣誓翻译员",
                member_no: "IPPTI 成员编号: " + memberNo,
                translator_service: "宣誓翻译员 - 语言服务: {{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}",
                decree_text: "印度尼西亚共和国法律部长法令: {{ $effectiveNoSk }} {{ $tglSkZh ? '日期 ' . $tglSkZh : '' }}",
                qr_title: "真实性验证",
                qr_caption: "扫描二维码验证证书真实性",
                ver_time_label: "验证时间:",
                verify_time: "{{ now()->format('Y-m-d') }} • {{ now()->format('H:i') }} UTC+7",
                banner_desc: "This translated document has been officially verified by IPPTI Verification System.",
                disclaimer_title: "官方免责声明",
                disclaimer_text: "此电子证书仅表明翻译文件数据已在 IPPTI 系统中验证。纸质文件的法律效力仍取决于宣誓翻译员的湿盖章、签名及适用法律法规。",
                footer_org: "印度尼西亚宣誓翻译员与口译员协会",
                footer_org_bottom: "IPPTI — 印度尼西亚宣誓翻译员与口译员协会",
                bottom_credit: isArchived ? "文件状态：已撤销" : "经过电子与密码学验证",
                sub_portal: "官方宣誓翻译验证门户",
            },
            ar: {
                cert_title: "شهادة إلكترونية",
                cert_subtitle: "نتيجة التحقق",
                cert_desc: "مستند مترجم محلف",
                badge_verified: "VERIFIED",
                badge_cancelled: "REVOKED",
                notice_title: isArchived ? "تم إلغاء المستند" : "تم التحقق من المستند رسمياً",
                notice_desc: isArchived 
                    ? "تم إلغاء تسجيل ترجمة هذا المستند بواسطة المترجم المعني ولم يعد صالحاً."
                    : "تم التحقق من هذا المستند المترجم بنجاح من خلال نظام IPPTI وإعلانه كترجمة محلفة صالحة وفقاً لبيانات التسجيل.",
                data_title: "بيانات التحقق",
                reg_no: "رقم التسجيل",
                doc_id: "معرف المستند",
                status: "حالة التحقق",
                status_val: isArchived ? "ملغى / Revoked" : "VERIFIED",
                trans_date: "تاريخ الترجمة",
                doc_type: "نوع المستند",
                lang_pair: "زوج اللغات",
                masked_name: "الاسم على المستند (مخفي)",
                translator_title: "المترجم المحلف",
                member_no: "رقم عضوية IPPTI: " + memberNo,
                translator_service: "مترجم محلف للغة {{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}",
                decree_text: "قرار وزير القانون في جمهورية إندونيسيا: {{ $effectiveNoSk }} {{ $tglSkAr ? 'بتاريخ ' . $tglSkAr : '' }}",
                qr_title: "التحقق من الأصالة",
                qr_caption: "امسح QR للتحقق من أصالة الشهادة",
                ver_time_label: "وقت التحقق:",
                verify_time: "{{ now()->format('Y-m-d') }} • {{ now()->format('H:i') }} UTC+7",
                banner_desc: "This translated document has been officially verified by IPPTI Verification System.",
                disclaimer_title: "إخلاء مسؤولية رسمي",
                disclaimer_text: "تؤكد هذه الشهادة الإلكترونية فقط أنه تم التحقق من بيانات المستند المترجم في نظام IPPTI. تعتمد الصلاحية القانونية للمستند المادي على الختم المائي وتوقيع المترجم المحلف والقوانين المعمول بها.",
                footer_org: "جمعية المترجمين المحلفين والمترجمين الفوريين في إندونيسيا",
                footer_org_bottom: "IPPTI — جمعية المترجمين المحلفين والمترجمين الفوريين في إندونيسيا",
                bottom_credit: isArchived ? "حالة المستند: ملغى" : "تم التحقق منه إلكترونياً وتشفيرياً",
                sub_portal: "البوابة الرسمية للتحقق من الترجمة المحلفة",
            },
            de: {
                cert_title: "E-ZERTIFIKAT",
                cert_subtitle: "VERIFIZIERUNGSERGEBNIS",
                cert_desc: "BEEIDIGT ÜBERSETZTES DOKUMENT",
                badge_verified: "VERIFIED",
                badge_cancelled: "REVOKED",
                notice_title: isArchived ? "DOKUMENT WIDERRUFEN / STORNIERT" : "DOKUMENT OFFIZIELL VERIFIZIERT",
                notice_desc: isArchived 
                    ? "Diese Übersetzungsregistrierung wurde vom zuständigen Übersetzer widerrufen bzw. storniert und ist nicht mehr gültig."
                    : "Dieses übersetzte Dokument wurde erfolgreich über das offizielle IPPTI-System verifiziert und gemäß den Registrierungsdaten als gültige beeidigte Übersetzung bestätigt.",
                data_title: "VERIFIZIERUNGSDATEN",
                reg_no: "Registrierungsnummer",
                doc_id: "Dokumenten-ID",
                status: "Verifizierungsstatus",
                status_val: isArchived ? "Widerrufen / Revoked" : "VERIFIED",
                trans_date: "Übersetzungsdatum",
                doc_type: "Dokumentenart",
                lang_pair: "Sprachpaar",
                masked_name: "NAME IM DOKUMENT (MASKIERT)",
                translator_title: "BEEIDIGTER ÜBERSETZER",
                member_no: "IPPTI-Mitglieds-Nr.: " + memberNo,
                translator_service: "Beeidigter Übersetzer für {{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}",
                decree_text: "Erlass des Justizministeriums der Republik Indonesien: {{ $effectiveNoSk }} {{ $tglSkDe ? 'vom ' . $tglSkDe : '' }}",
                qr_title: "ECHTHEITSPRÜFUNG",
                qr_caption: "QR-Code scannen, um die Echtheit des Zertifikats zu prüfen",
                ver_time_label: "PRÜFZEITPUNKT:",
                verify_time: "{{ now()->format('d.m.Y') }} • {{ now()->format('H:i') }} UTC+7",
                banner_desc: "Dieses übersetzte Dokument wurde offiziell durch das IPPTI-Verifizierungssystem bestätigt.",
                disclaimer_title: "OFFIZIELLER HAFTUNGSAUSSCHLUSS",
                disclaimer_text: "Dieses elektronische Zertifikat bestätigt ausschließlich, dass die Daten des übersetzten Dokuments im IPPTI-System verifiziert wurden. Die Rechtsgültigkeit des physischen Dokuments beruht weiterhin auf dem Originalstempel, der Unterschrift des beeidigten Übersetzers und den geltenden gesetzlichen Vorschriften.",
                footer_org: "VERBAND DER BEEIDIGTEN ÜBERSETZER UND DOLMETSCHER IN INDONESIEN",
                footer_org_bottom: "IPPTI — Verband der beeidigten Übersetzer und Dolmetscher in Indonesien",
                bottom_credit: isArchived ? "DOKUMENTENSTATUS: WIDERRUFEN" : "ELEKTRONISCH & KRYPTOGRAFISCH VERIFIZIERT",
                sub_portal: "Offizielles Verifizierungsportal für beeidigte Übersetzungen",
            },
            pt: {
                cert_title: "CERTIFICADO ELETRÓNICO",
                cert_subtitle: "RESULTADO DA VERIFICAÇÃO",
                cert_desc: "DOCUMENTO DE TRADUÇÃO JURAMENTADA",
                badge_verified: "VERIFIED",
                badge_cancelled: "REVOKED",
                notice_title: isArchived ? "DOCUMENTO REVOGADO / CANCELADO" : "DOCUMENTO OFICIALMENTE VERIFICADO",
                notice_desc: isArchived 
                    ? "Este registo de tradução foi revogado ou cancelado pelo respectivo tradutor e não é mais válido."
                    : "O presente documento traduzido foi verificado com êxito através do sistema oficial da IPPTI, tendo sido confirmada a validade da tradução juramentada de acordo com os dados de registo.",
                data_title: "DADOS DE VERIFICAÇÃO",
                reg_no: "Número de Registo",
                doc_id: "ID do Documento",
                status: "Estado da Verificação",
                status_val: isArchived ? "Revogado / Revoked" : "VERIFIED",
                trans_date: "Data da Tradução",
                doc_type: "Tipo de Documento",
                lang_pair: "Par Linguístico",
                masked_name: "NOME NO DOCUMENTO (OCULTADO)",
                translator_title: "TRADUTOR JURAMENTADO",
                member_no: "Nº de Membro IPPTI: " + memberNo,
                translator_service: "Tradutor Juramentado para {{ $document ? ($document->translator->language_services ?: $document->language_pair) : '' }}",
                decree_text: "Decreto do Ministério da Justiça da República da Indonésia: {{ $effectiveNoSk }} {{ $tglSkPt ? 'de ' . $tglSkPt : '' }}",
                qr_title: "VERIFICAÇÃO DE AUTENTICIDADE",
                qr_caption: "Leia o código QR para verificar a autenticidade do certificado.",
                ver_time_label: "HORÁ DA VERIFICAÇÃO:",
                verify_time: "{{ now()->format('d/m/Y') }} • {{ now()->format('H:i') }} UTC+7",
                banner_desc: "O presente documento traduzido foi oficialmente verificado através do Sistema de Verificação da IPPTI.",
                disclaimer_title: "AVISO LEGAL",
                disclaimer_text: "Este certificado eletrônico declara apenas que os dados do documento traduzido foram verificados no sistema da IPPTI. A validade jurídica do documento físico continua dependendo do carimbo original, da assinatura do tradutor juramentado e da legislação aplicável.",
                footer_org: "ASSOCIAÇÃO DE TRADUTORES E INTÉRPRETES JURAMENTADOS DA INDONÉSIA",
                footer_org_bottom: "IPPTI — Associação de Tradutores e Intérpretes Juramentados da Indonésia",
                bottom_credit: isArchived ? "ESTADO DO DOCUMENTO: REVOGADO" : "VERIFICADO ELETRONICAMENTE E CRIPTOGRAFICAMENTE",
                sub_portal: "Portal Oficial de Verificação de Tradução Juramentada",
            }
        };

        let currentLang = localStorage.getItem('docverify_lang') || 'id';

        function changeLanguage(lang) {
            currentLang = lang;
            localStorage.setItem('docverify_lang', lang);
            updateUILanguage();
        }

        function updateUILanguage() {
            const t = certTranslations[currentLang] || certTranslations['id'];
            const isRtl = currentLang === 'ar';
            const translatedDocLangPair = window.translateLanguageDirections ? window.translateLanguageDirections(rawDocLangPair, currentLang) : rawDocLangPair;
            const translatedTranslatorServices = window.translateLanguageDirections ? window.translateLanguageDirections(rawTranslatorServices, currentLang) : rawTranslatorServices;
            const translatorServicePrefix = {
                id: "Penerjemah Tersumpah Bahasa ",
                en: "Sworn Translator for ",
                zh: "宣誓翻译员 - 语言服务: ",
                ar: "مترجم محلف للغة ",
                de: "Beeidigter Übersetzer für ",
                pt: "Tradutor Juramentado para ",
            }[currentLang] || "Penerjemah Tersumpah Bahasa ";

            const bodyLayout = document.getElementById('body-layout');
            if (bodyLayout) bodyLayout.dir = isRtl ? 'rtl' : 'ltr';

            const pdfCard = document.getElementById('pdf-card');
            if (pdfCard) pdfCard.dir = isRtl ? 'rtl' : 'ltr';

            // Set translated texts
            const elMap = {
                'cert-header-org': t.footer_org,
                'cert-header-org-mobile': t.footer_org,
                'cert-title': t.cert_title,
                'cert-title-mobile': t.cert_title,
                'cert-subtitle': t.cert_subtitle,
                'cert-subtitle-mobile': t.cert_subtitle,
                'cert-notice-title': t.notice_title,
                'cert-notice-desc': t.notice_desc,
                'cert-data-title': t.data_title,
                'cert-label-reg-no': t.reg_no,
                'cert-label-doc-id': t.doc_id,
                'cert-label-trans-date': t.trans_date,
                'cert-value-trans-date': currentLang === 'id' ? dateId : (currentLang === 'de' ? dateDe : (currentLang === 'pt' ? datePt : dateEn)),
                'cert-label-status': t.status,
                'cert-value-status': t.status_val,
                'cert-label-doc-type': t.doc_type,
                'cert-label-lang-pair': t.lang_pair,
                'cert-value-lang-pair': translatedDocLangPair,
                'cert-label-masked-name': t.masked_name,
                'cert-label-translator-title': t.translator_title,
                'cert-value-member-no': t.member_no,
                'cert-value-translator-service': translatorServicePrefix + translatedTranslatorServices,
                'cert-value-decree': t.decree_text,
                'cert-qr-title': t.qr_title,
                'cert-qr-caption': t.qr_caption,
                'cert-label-ver-time': t.ver_time_label,
                'cert-verify-time': t.verify_time,
                'cert-banner-status-desc': t.banner_desc,
                'cert-disclaimer-title': t.disclaimer_title,
                'cert-disclaimer-text': t.disclaimer_text,
                'cert-footer-org-bottom': t.footer_org_bottom,
                'label-bottom-credit': t.bottom_credit,
                'sub-header-portal': t.sub_portal,
            };

            for (const [id, text] of Object.entries(elMap)) {
                const node = document.getElementById(id);
                if (node) node.innerText = text;
            }

            // Status Badge & Notice Banner Styling
            const statusBadge = document.getElementById('cert-status-badge');
            const statusBadgeMobile = document.getElementById('cert-status-badge-mobile');
            const badgeText = document.getElementById('cert-badge-text');
            const badgeIcon = document.getElementById('cert-badge-icon');
            const badgeIconMobile = document.getElementById('cert-badge-icon-mobile');
            const noticeBox = document.getElementById('cert-notice-box');
            const noticeIconBg = document.getElementById('cert-notice-icon-bg');
            const certValStatus = document.getElementById('cert-value-status');
            const certBannerBar = document.getElementById('cert-status-banner-bar');
            const certBannerText = document.getElementById('cert-banner-status-text');
            const certStatusCheck = document.getElementById('cert-status-check');

            if (isArchived) {
                if (badgeText) badgeText.innerText = t.badge_cancelled;
                if (statusBadge) statusBadge.className = "w-9 h-9 bg-[#DC2626] text-white rounded-lg flex flex-col items-center justify-center flex-shrink-0 shadow-xs";
                if (statusBadgeMobile) statusBadgeMobile.className = "w-16 h-16 bg-[#DC2626] text-white rounded-full flex items-center justify-center shadow-md ring-4 ring-rose-100 flex-shrink-0";
                if (badgeIcon) badgeIcon.setAttribute('data-lucide', 'alert-triangle');
                if (badgeIconMobile) badgeIconMobile.setAttribute('data-lucide', 'alert-triangle');
                if (noticeBox) noticeBox.className = "flex items-center gap-3 p-2 px-3 text-left bg-rose-50/80 rounded-lg border border-rose-200";
                if (noticeIconBg) noticeIconBg.className = "w-8 h-8 bg-[#DC2626] text-white rounded-lg flex items-center justify-center flex-shrink-0 shadow-xs";
                if (certValStatus) certValStatus.className = "font-extrabold uppercase text-[11px] text-rose-600";
                if (certBannerBar) certBannerBar.className = "bg-[#DC2626] text-white p-2 rounded-lg flex flex-row items-center justify-between gap-2 shadow-xs";
                if (certBannerText) certBannerText.innerText = "REVOKED";
                if (certStatusCheck) {
                    certStatusCheck.setAttribute('data-lucide', 'x-circle');
                    certStatusCheck.className = "w-3.5 h-3.5 text-rose-600";
                }
            } else {
                if (badgeText) badgeText.innerText = t.badge_verified;
                if (statusBadge) statusBadge.className = "w-9 h-9 bg-[#16A34A] text-white rounded-lg flex flex-col items-center justify-center flex-shrink-0 shadow-xs";
                if (statusBadgeMobile) statusBadgeMobile.className = "w-16 h-16 bg-[#16A34A] text-white rounded-full flex items-center justify-center shadow-md ring-4 ring-emerald-100 flex-shrink-0";
                if (badgeIcon) badgeIcon.setAttribute('data-lucide', 'check-circle-2');
                if (badgeIconMobile) badgeIconMobile.setAttribute('data-lucide', 'check-circle-2');
                if (noticeBox) noticeBox.className = "flex items-center gap-3 p-2 px-3 text-left bg-emerald-50/70 rounded-lg border border-emerald-200/90";
                if (noticeIconBg) noticeIconBg.className = "w-8 h-8 bg-[#16A34A] text-white rounded-lg flex items-center justify-center flex-shrink-0 shadow-xs";
                if (certValStatus) certValStatus.className = "font-extrabold uppercase text-[11px] text-[#16A34A]";
                if (certBannerBar) certBannerBar.className = "bg-[#16A34A] text-white p-2 rounded-lg flex flex-row items-center justify-between gap-2 shadow-xs";
                if (certBannerText) certBannerText.innerText = "VERIFIED";
                if (certStatusCheck) {
                    certStatusCheck.setAttribute('data-lucide', 'check-circle-2');
                    certStatusCheck.className = "w-3.5 h-3.5 text-[#16A34A]";
                }
            }

            // Highlight language button
            ['id', 'en', 'zh', 'ar', 'de', 'pt'].forEach(l => {
                const btn = document.getElementById(`lang-${l}`);
                if (btn) {
                    if (l === currentLang) {
                        btn.className = "px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer bg-[#1E3A8A] text-white shadow-xs";
                    } else {
                        btn.className = "px-2.5 py-0.5 rounded text-[10px] font-extrabold tracking-wider transition cursor-pointer text-slate-500 hover:text-slate-900";
                    }
                }
            });

            if (window.lucide) lucide.createIcons();
        }

        // Initialize UI language
        updateUILanguage();

        /**
         * PNG-to-PDF Single Page Guarantee Generator (html2canvas + jsPDF)
         * Converts DOM card to PNG image and fits mathematically onto 1 single A4 PDF page.
         */
        async function downloadPDF() {
            const btn = document.getElementById('btn-download-pdf');
            const element = document.getElementById('pdf-card');
            if (!element) return;

            const originalBtnHTML = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<div class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div><span>Mengunduh E-Sertifikat A4...</span>';
            }

            const docId = "{{ $document ? $document->document_id : 'doc' }}";
            const filename = 'E-Sertifikat_Verifikasi_IPPTI_' + docId + '.pdf';

            // Save original styling & add PDF export class to force desktop 2-column header
            const originalWidth = element.style.width;
            element.classList.add('is-exporting-pdf');

            try {
                // Ensure fonts are completely loaded before capturing canvas
                if (document.fonts && document.fonts.ready) {
                    await document.fonts.ready;
                }

                // Ensure html2canvas & jsPDF script availability
                if (typeof html2canvas === 'undefined') {
                    await new Promise((res, rej) => {
                        const s = document.createElement('script');
                        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
                        s.onload = res;
                        s.onerror = rej;
                        document.head.appendChild(s);
                    });
                }
                if (typeof jspdf === 'undefined' && typeof window.jspdf === 'undefined') {
                    await new Promise((res, rej) => {
                        const s = document.createElement('script');
                        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
                        s.onload = res;
                        s.onerror = rej;
                        document.head.appendChild(s);
                    });
                }

                // Lock element width for consistent crisp rendering
                element.style.width = '750px';

                // Render DOM element to high-resolution PNG canvas
                const canvas = await html2canvas(element, {
                    scale: 2.5,
                    useCORS: true,
                    allowTaint: true,
                    logging: false,
                    backgroundColor: '#ffffff',
                    windowWidth: 800,
                    scrollX: 0,
                    scrollY: 0
                });

                const imgData = canvas.toDataURL('image/png');

                // Initialize A4 PDF (Portrait: 210mm x 297mm)
                const { jsPDF } = window.jspdf || jspdf;
                const pdf = new jsPDF('p', 'mm', 'a4');

                const pdfWidth = 210;
                const pdfHeight = 297;
                const margin = 5; // 5mm margin around page

                const printableWidth = pdfWidth - (margin * 2);
                const printableHeight = pdfHeight - (margin * 2);

                // Calculate image height based on canvas aspect ratio
                let imgWidth = printableWidth;
                let imgHeight = (canvas.height * imgWidth) / canvas.width;

                // Scale down if height exceeds printable area to GUARANTEE EXACT 1 PAGE
                if (imgHeight > printableHeight) {
                    imgHeight = printableHeight;
                    imgWidth = (canvas.width * imgHeight) / canvas.height;
                }

                // Center image on the single A4 page
                const xPos = margin + (printableWidth - imgWidth) / 2;
                const yPos = margin + (printableHeight - imgHeight) / 2;

                pdf.addImage(imgData, 'PNG', xPos, yPos, imgWidth, imgHeight);
                pdf.save(filename);
            } catch (err) {
                console.error('Generasi PDF bermasalah, mencetak secara langsung:', err);
                window.print();
            } finally {
                element.classList.remove('is-exporting-pdf');
                element.style.width = originalWidth;
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalBtnHTML || '<i data-lucide="download" class="w-4.5 h-4.5 text-white"></i><span>Download E-Sertifikat PDF (A4)</span>';
                    if (window.lucide) lucide.createIcons();
                }
            }
        }
    </script>
</body>
</html>
