<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DocumentType extends Model
{
    protected $fillable = [
        'name',
    ];

    /**
     * Classify any raw document_type string (including bilingual titles, German/Japanese/Chinese
     * certificate titles with numbers/dates, and minor typos) into a clean official category
     * for accurate Admin Dashboard distribution reporting.
     */
    public static function classifyCategory(?string $rawType): string
    {
        $raw = trim((string) $rawType);
        if ($raw === '') {
            return 'Dokumen Resmi Lainnya';
        }

        $s = mb_strtolower($raw);
        $s = str_replace(['–', '—', '_'], ['-', '-', ' '], $s);
        $s = preg_replace('/\s+/', ' ', $s) ?? $s;

        // 1. Kartu Tanda Penduduk (KTP)
        if (
            preg_match('/\b(ktp|e-ktp|ektp|personalausweis)\b/u', $s)
            || str_contains($s, 'kartu tanda penduduk')
            || str_contains($s, 'resident identity card')
            || str_contains($s, 'identity card')
            || str_contains($s, 'identitas penduduk')
        ) {
            return 'Kartu Tanda Penduduk (KTP)';
        }

        // 2. Akta Kelahiran
        if (
            str_contains($s, 'akta lahir')
            || str_contains($s, 'akte lahir')
            || str_contains($s, 'akta kelahiran')
            || str_contains($s, 'akte kelahiran')
            || str_contains($s, 'birth certificate')
            || str_contains($s, 'geburtsurkunde')
            || str_contains($s, 'geburtseintrag')
            || str_contains($s, 'geburtsregister')
            || str_contains($s, 'shussei')
            || str_contains($s, '出生')
        ) {
            return 'Akta Kelahiran';
        }

        // 3. Akta Perkawinan / Buku Nikah
        if (
            str_contains($s, 'buku nikah')
            || str_contains($s, 'akta nikah')
            || str_contains($s, 'akte nikah')
            || str_contains($s, 'surat nikah')
            || str_contains($s, 'akta perkawinan')
            || str_contains($s, 'akte perkawinan')
            || str_contains($s, 'kutipan akta nikah')
            || str_contains($s, 'marriage')
            || str_contains($s, 'heiratseintrag')
            || str_contains($s, 'heiratsurkunde')
            || str_contains($s, 'trauschein')
            || str_contains($s, 'trauzeugnis')
            || str_contains($s, 'eheschließung')
            || str_contains($s, 'eheschliessung')
            || str_contains($s, 'ehefähigkeit')
            || str_contains($s, 'ehefaehigkeit')
            || str_contains($s, 'perjanjian perkawinan')
            || str_contains($s, 'pra-nikah')
            || str_contains($s, 'pranikah')
            || str_contains($s, '结婚')
        ) {
            return 'Akta Perkawinan & Buku Nikah';
        }

        // 4. Akta Perceraian (checked before generic Akta / Putusan)
        if (
            str_contains($s, 'perceraian')
            || str_contains($s, 'cerai')
            || str_contains($s, 'divorce')
            || str_contains($s, 'scheidung')
        ) {
            return 'Akta Perceraian & Hukum Keluarga';
        }

        // 5. Akta Kematian
        if (
            str_contains($s, 'kematian')
            || str_contains($s, 'death certificate')
            || str_contains($s, 'sterbeurkunde')
            || str_contains($s, 'sterbeeintrag')
        ) {
            return 'Akta Kematian';
        }

        // 6. Kartu Keluarga (KK)
        if (
            str_contains($s, 'kartu keluarga')
            || preg_match('/\bkk\b/u', $s)
            || str_contains($s, 'family register')
            || str_contains($s, 'family card')
            || str_contains($s, 'familienbuch')
            || str_contains($s, 'meldebescheinigung')
            || str_contains($s, 'koseki')
        ) {
            return 'Kartu Keluarga (KK)';
        }

        // 7. Rekening Koran & Dokumen Bank
        if (
            str_contains($s, 'rekening koran')
            || str_contains($s, 'bank statement')
            || str_contains($s, 'account statement')
            || str_contains($s, 'kontoauszug')
            || str_contains($s, 'referensi bank')
            || str_contains($s, 'bank reference')
            || str_contains($s, 'bukti transfer')
            || str_contains($s, 'deposit slip')
            || str_contains($s, 'mutasi rekening')
            || str_contains($s, 'tabungan')
        ) {
            return 'Rekening Koran & Dokumen Bank';
        }

        // 8. Transkrip Nilai & Rapor
        if (
            str_contains($s, 'transkrip')
            || str_contains($s, 'transcript')
            || str_contains($s, 'rapor')
            || str_contains($s, 'raport')
            || str_contains($s, 'notenübersicht')
            || str_contains($s, 'notenuebersicht')
            || str_contains($s, 'leistungszeugnis')
            || str_contains($s, 'daftar nilai')
            || str_contains($s, 'report card')
            || str_contains($s, 'hasil studi')
            || str_contains($s, 'khs')
        ) {
            return 'Transkrip Nilai & Rapor';
        }

        // 9. Ijazah & Kelulusan
        if (
            str_contains($s, 'ijazah')
            || str_contains($s, 'ijasah')
            || str_contains($s, 'diploma')
            || str_contains($s, 'surat keterangan lulus')
            || str_contains($s, 'skl')
            || str_contains($s, 'yudisium')
            || str_contains($s, 'abschlussurkunde')
            || str_contains($s, 'abschlusszeugnis')
            || str_contains($s, 'abitur')
            || str_contains($s, 'bachelor')
            || str_contains($s, 'master')
            || str_contains($s, 'degree certificate')
            || str_contains($s, 'skripsi')
            || str_contains($s, 'tesis')
            || str_contains($s, 'disertasi')
            || str_contains($s, 'sertifikat kompetensi')
            || str_contains($s, 'ijazah/sttb')
            || str_contains($s, 'sttb')
        ) {
            return 'Ijazah & Dokumen Kelulusan';
        }

        // 10. Perizinan Usaha (SIUP, NIB, TDP, Ekspor, PBG/IMB, SKDP)
        if (
            str_contains($s, 'siup')
            || str_contains($s, 'surat izin usaha')
            || str_contains($s, 'nib')
            || str_contains($s, 'nomor induk berusaha')
            || str_contains($s, 'tanda daftar perusahaan')
            || preg_match('/\b(tdp|skdp|imb|pbg|amdal|oss)\b/u', $s)
            || str_contains($s, 'domisili perusahaan')
            || str_contains($s, 'sertifikat ekspor')
            || str_contains($s, 'export certificate')
            || str_contains($s, 'izin usaha')
            || str_contains($s, 'business license')
            || str_contains($s, 'gewerbeanmeldung')
        ) {
            return 'Perizinan Usaha (SIUP / NIB / Ekspor)';
        }

        // 11. Pajak (NPWP, SPT, BPE)
        if (
            str_contains($s, 'npwp')
            || str_contains($s, 'wajib pajak')
            || preg_match('/\b(spt|bpe|pajak|tax|steuer)\b/u', $s)
            || str_contains($s, 'bukti penerimaan elektronik')
            || str_contains($s, 'pemberitahuan pajak')
        ) {
            return 'Pajak (NPWP / SPT / BPE)';
        }

        // 12. Akta Perusahaan & Notaris (Pendirian, Anggaran Dasar, PKPS, AJB, Hibah, Wasiat)
        if (
            str_contains($s, 'akta pendirian')
            || str_contains($s, 'akta notaris')
            || str_contains($s, 'anggaran dasar')
            || str_contains($s, 'pemegang saham')
            || str_contains($s, 'pkps')
            || str_contains($s, 'rups')
            || str_contains($s, 'akta jual beli')
            || str_contains($s, 'akta hibah')
            || str_contains($s, 'akta pemberian hak')
            || str_contains($s, 'company profile')
            || str_contains($s, 'profil perusahaan')
            || str_contains($s, 'handelsregister')
            || str_contains($s, 'articles of association')
            || str_contains($s, 'deed of establishment')
            || str_contains($s, 'surat wasiat')
            || str_contains($s, 'akta perubahan')
        ) {
            return 'Akta Perusahaan & Notaris';
        }

        // 13. Perjanjian & Kontrak
        if (
            str_contains($s, 'perjanjian')
            || str_contains($s, 'kontrak')
            || str_contains($s, 'contract')
            || str_contains($s, 'agreement')
            || str_contains($s, 'memorandum of understanding')
            || preg_match('/\bmou\b/u', $s)
            || str_contains($s, 'addendum')
            || str_contains($s, 'vertrag')
            || str_contains($s, 'deed of child custody')
        ) {
            return 'Perjanjian & Kontrak';
        }

        // 14. Putusan Pengadilan, SKCK & Dokumen Hukum
        if (
            str_contains($s, 'putusan')
            || str_contains($s, 'penetapan pengadilan')
            || str_contains($s, 'pengadilan')
            || str_contains($s, 'urteil')
            || str_contains($s, 'beschluss')
            || str_contains($s, 'skck')
            || str_contains($s, 'catatan kepolisian')
            || str_contains($s, 'police clearance')
            || str_contains($s, 'führungszeugnis')
            || str_contains($s, 'fuehrungszeugnis')
            || str_contains($s, 'alat bukti')
            || str_contains($s, 'berita acara')
            || str_contains($s, 'niederschrift')
            || str_contains($s, 'gugatan')
            || str_contains($s, 'court')
        ) {
            return 'Putusan Pengadilan, SKCK & Hukum';
        }

        // 15. Surat Kuasa, Pernyataan & SKBM
        if (
            str_contains($s, 'surat kuasa')
            || str_contains($s, 'vollmacht')
            || str_contains($s, 'power of attorney')
            || str_contains($s, 'surat pernyataan')
            || str_contains($s, 'verzichtserklärung')
            || str_contains($s, 'verzichtsurkunde')
            || str_contains($s, 'erklärung')
            || str_contains($s, 'erklaerung')
            || str_contains($s, 'belum menikah')
            || str_contains($s, 'skbm')
            || str_contains($s, 'single status')
            || str_contains($s, 'ledigkeitsbescheinigung')
            || str_contains($s, 'affidavit')
            || str_contains($s, 'melepaskan hak')
        ) {
            return 'Surat Kuasa, Pernyataan & SKBM';
        }

        // 16. Laporan Keuangan, Slip Gaji, Invoice & Ketenagakerjaan
        if (
            str_contains($s, 'laporan keuangan')
            || str_contains($s, 'laporan audit')
            || str_contains($s, 'laba rugi')
            || str_contains($s, 'neraca')
            || str_contains($s, 'payslip')
            || str_contains($s, 'slip gaji')
            || str_contains($s, 'gehaltsabrechnung')
            || str_contains($s, 'invoice')
            || str_contains($s, 'faktur')
            || str_contains($s, 'purchase order')
            || str_contains($s, 'employment')
            || str_contains($s, 'keterangan kerja')
            || str_contains($s, 'pengalaman kerja')
            || str_contains($s, 'surat rekomendasi')
            || str_contains($s, 'reference letter')
            || str_contains($s, 'proposal bisnis')
        ) {
            return 'Keuangan, Slip Gaji & Kerja';
        }

        // 17a. Paspor
        if (
            str_contains($s, 'paspor')
            || str_contains($s, 'passport')
            || str_contains($s, 'reisepass')
        ) {
            return 'Paspor';
        }

        // 17b. Visa
        if (str_contains($s, 'visa')) {
            return 'Visa';
        }

        // 17c. SIM (Surat Izin Mengemudi)
        if (
            str_contains($s, 'surat izin mengemudi')
            || preg_match('/\bsim\b/u', $s)
            || str_contains($s, 'driver')
            || str_contains($s, 'driving license')
            || str_contains($s, 'führerschein')
            || str_contains($s, 'fuehrerschein')
        ) {
            return 'SIM (Surat Izin Mengemudi)';
        }

        // 17d. Izin Tinggal & Domisili (KITAS / KITAP / KIA / Domisili)
        if (
            str_contains($s, 'kitas')
            || str_contains($s, 'kitap')
            || str_contains($s, 'izin tinggal')
            || str_contains($s, 'residence permit')
            || str_contains($s, 'aufenthaltstitel')
            || preg_match('/\b(kia|imta|rptka|stm)\b/u', $s)
            || str_contains($s, 'surat sponsor')
            || str_contains($s, 'keterangan pindah')
            || str_contains($s, 'domisili')
        ) {
            return 'Izin Tinggal & Domisili (KITAS / KIA)';
        }

        // 18. Kesehatan & Medis
        if (
            str_contains($s, 'vaksin')
            || str_contains($s, 'vaccine')
            || str_contains($s, 'keterangan sehat')
            || str_contains($s, 'dokter')
            || str_contains($s, 'rekam medis')
            || str_contains($s, 'medical')
            || str_contains($s, 'laboratorium')
            || str_contains($s, 'lab ')
            || str_contains($s, 'resep')
            || str_contains($s, 'msds')
            || str_contains($s, 'material safety')
            || str_contains($s, 'kesehatan')
            || str_contains($s, 'impfpass')
        ) {
            return 'Kesehatan & Medis';
        }

        // 19. Properti & Pertanahan
        if (
            str_contains($s, 'hak milik')
            || preg_match('/\b(shm|hgb|shgb|apht)\b/u', $s)
            || str_contains($s, 'hak guna bangunan')
            || str_contains($s, 'buku tanah')
            || str_contains($s, 'sertifikat tanah')
            || str_contains($s, 'grundbuch')
        ) {
            return 'Properti & Pertanahan (SHM / HGB)';
        }

        // 20. Sertifikat, Merk, Label & Pelatihan
        if (
            str_contains($s, 'sertifikat')
            || str_contains($s, 'certificate')
            || str_contains($s, 'piagam')
            || str_contains($s, 'merk dagang')
            || str_contains($s, 'merek')
            || str_contains($s, 'paten')
            || str_contains($s, 'label kemasan')
            || str_contains($s, 'lebel kemasan')
            || str_contains($s, 'manual')
            || str_contains($s, 'sop')
        ) {
            return 'Sertifikat, Merk & Label Produk';
        }

        // 21. Surat Keterangan Umum
        if (
            str_contains($s, 'surat keterangan')
            || str_contains($s, 'bescheinigung')
            || str_contains($s, 'keterangan kehilangan')
        ) {
            return 'Surat Keterangan Resmi';
        }

        return 'Dokumen Resmi Lainnya';
    }

    /**
     * Group raw document_type counts into clean canonical categories for Dashboard distribution.
     *
     * @param iterable $rawStats Items with ->document_type and ->count
     * @return Collection<int, object>
     */
    public static function groupDistribution(iterable $rawStats): Collection
    {
        $buckets = [];

        foreach ($rawStats as $row) {
            $rawName = trim((string) ($row->document_type ?? ''));
            $cnt = (int) ($row->count ?? 0);
            if ($cnt <= 0) {
                continue;
            }

            $category = static::classifyCategory($rawName);
            if (!isset($buckets[$category])) {
                $buckets[$category] = [
                    'document_type' => $category,
                    'count' => 0,
                    'variants_count' => 0,
                    'sample_variants' => [],
                ];
            }

            $buckets[$category]['count'] += $cnt;
            $buckets[$category]['variants_count']++;
            if (count($buckets[$category]['sample_variants']) < 4 && $rawName !== '') {
                $buckets[$category]['sample_variants'][] = $rawName . ' (' . $cnt . ')';
            }
        }

        return collect($buckets)
            ->sortByDesc('count')
            ->values()
            ->map(function (array $item) {
                return (object) [
                    'document_type' => $item['document_type'],
                    'count' => $item['count'],
                    'variants_count' => $item['variants_count'],
                    'sample_variants_text' => implode(', ', $item['sample_variants']),
                ];
            });
    }

    /**
     * Determine whether a DocumentType name is a clean reusable master label
     * (filtering out legacy auto-created entries polluted with certificate numbers/dates).
     */
    public static function isCleanMasterLabel(?string $name): bool
    {
        $n = trim((string) $name);
        if ($n === '' || mb_strlen($n) < 2 || mb_strlen($n) > 85) {
            return false;
        }
        // Exclude entries containing certificate/registration numbers like "Nr.", "No.", or 4+ digits (years/IDs)
        if (preg_match('/\b(nr\.|no\.|nomor)\s*[\dA-Z]/iu', $n)) {
            return false;
        }
        if (preg_match('/\d{4,}/', $n)) {
            return false;
        }
        // Exclude entries containing slash-separated certificate numbers like "400.3.11.1/305/..."
        if (preg_match('/\d+\s*\/\s*[A-Z0-9]/i', $n)) {
            return false;
        }
        return true;
    }

    /**
     * Return clean, deduplicated Master Document Types suitable for user dropdown selection.
     *
     * @return Collection<int, self>
     */
    public static function selectableList(): Collection
    {
        $all = static::orderBy('name', 'asc')->get();
        $seen = [];
        $clean = [];

        foreach ($all as $item) {
            $name = trim((string) $item->name);
            if (!static::isCleanMasterLabel($name)) {
                continue;
            }
            $key = mb_strtolower(preg_replace('/\s+/', ' ', $name) ?? $name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $clean[] = $item;
        }

        return collect($clean);
    }

    /**
     * Find an existing Master DocumentType case-insensitively or create a new clean one.
     *
     * @return array{name: string, created: bool, model: self}
     */
    public static function findOrCreateCanonical(string $rawName): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $rawName) ?? $rawName);
        $lower = mb_strtolower($clean);

        $existing = static::whereRaw('LOWER(TRIM(name)) = ?', [$lower])->first();
        if ($existing) {
            return [
                'name' => $existing->name,
                'created' => false,
                'model' => $existing,
            ];
        }

        $created = static::create(['name' => $clean]);
        return [
            'name' => $created->name,
            'created' => true,
            'model' => $created,
        ];
    }
}
