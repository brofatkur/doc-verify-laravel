<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\Document;

class DocumentController extends Controller
{
    private function generateDocumentId()
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Document::where("document_id", $code)->exists());

        return $code;
    }

    private function generateRegNumber()
    {
        return mt_rand(100000, 900000) . substr(time(), -4);
    }

    private function normalizeKey($key)
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string)$key)));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(
                ["success" => false, "error" => "Akses ditolak."],
                403,
            );
        }

        if (!$user->isVerifiedTranslator()) {
            return redirect('/admin')->withErrors([
                'verification' => 'Akun Anda sedang menunggu verifikasi Pengurus Admin IPPTI. Fitur input data dokumen baru dapat digunakan setelah akun Anda diverifikasi.'
            ]);
        }

        if ($user->isMembershipExpired()) {
            return redirect('/admin')->withErrors([
                'membership' => 'Masa aktif keanggotaan tahunan IPPTI Anda telah berakhir (Expired). Silakan lakukan perpanjangan keanggotaan terlebih dahulu untuk mengaktifkan kembali fitur input dokumen.'
            ]);
        }

        $request->validate([
            "registration_number" => "nullable|string|max:255",
            "document_date" => "required|date",
            "document_type" => "required|string|max:255",
            "new_document_type" => "nullable|string|max:120",
            "language_pair" => "required|string|max:255",
            "client_name" => "required|string|max:255",
        ]);

        $selectedDocType = trim((string)$request->input('document_type'));
        if ($selectedDocType === '__NEW__') {
            $newDocTypeInput = trim((string)$request->input('new_document_type'));
            if (mb_strlen($newDocTypeInput) < 2) {
                return back()->withErrors([
                    'new_document_type' => 'Silakan masukkan nama tipe dokumen baru (minimal 2 karakter).'
                ])->withInput();
            }
            $docTypeRes = \App\Models\DocumentType::findOrCreateCanonical($newDocTypeInput);
            $finalDocType = $docTypeRes['name'];
            if ($docTypeRes['created']) {
                \App\Models\AuditLog::log('CREATE_DOCUMENT_TYPE_BY_USER', \App\Models\DocumentType::class, $docTypeRes['model']->id, null, $docTypeRes['model']->toArray());
            }
        } else {
            $docTypeRes = \App\Models\DocumentType::findOrCreateCanonical($selectedDocType);
            $finalDocType = $docTypeRes['name'];
        }

        $regNumber = $request->filled("registration_number")
            ? trim($request->registration_number)
            : $this->generateRegNumber();

        // Check if registration number already exists for this translator (REV-08 rule)
        $existsSameTranslator = Document::where('registration_number', $regNumber)
            ->where('translator_id', $user->id)
            ->exists();

        if ($existsSameTranslator) {
            return back()->withErrors(['registration_number' => 'Nomor registrasi sudah terdaftar untuk akun Penerjemah Anda. Silakan ubah secara manual.'])->withInput();
        }

        // Check points balance (1,000 points per document)
        $pointsCost = 1000;
        if (($user->points ?? 0) < $pointsCost) {
            return back()->withErrors([
                'points' => 'Saldo Poin Anda tidak mencukupi untuk melakukan registrasi dokumen (Dibutuhkan ' . number_format($pointsCost, 0, ',', '.') . ' Poin, Saldo Poin Anda saat ini: ' . number_format($user->points ?? 0, 0, ',', '.') . ' Poin). Silakan hubungi Administrator IPPTI untuk melakukan pengisian ulang (top-up) poin.'
            ])->withInput();
        }

        // Enforce strict SK language direction restriction for Sworn Translators
        $finalLangPair = trim($request->language_pair);
        if ($user->role === 'TRANSLATOR') {
            $allowedPairs = $user->allowedLanguagePairs();
            if (empty($allowedPairs)) {
                return back()->withErrors([
                    'language_pair' => 'Profil Anda belum memiliki arah bahasa SK Kemenkum RI yang terdaftar. Silakan ajukan penambahan arah bahasa melalui menu Profil dengan mengunggah SK Kemenkum RI Anda.'
                ])->withInput();
            }
            $matchedPair = $user->matchAllowedLanguagePair($finalLangPair);
            if ($matchedPair === null) {
                return back()->withErrors([
                    'language_pair' => 'Pasangan bahasa "' . $finalLangPair . '" tidak sesuai dengan arah bahasa SK Kemenkum RI Anda. Anda hanya diizinkan memilih: ' . implode(', ', $allowedPairs) . '.'
                ])->withInput();
            }
            $finalLangPair = $matchedPair;
        }

        $documentId = $this->generateDocumentId();

        $doc = Document::create([
            "document_id" => $documentId,
            "registration_number" => $regNumber,
            "document_date" => $request->document_date,
            "document_type" => $finalDocType,
            "language_pair" => $finalLangPair,
            "client_name" => trim($request->client_name),
            "status" => "Selesai",
            "is_qr_generated" => true,
            "translator_id" => $user->id,
        ]);

        // Record debit mutation in point_transactions ledger
        $user->debitPoints(
            $pointsCost,
            'Potongan Verifikasi Dokumen #' . $doc->document_id . ' (' . $doc->client_name . ')',
            'document_verification',
            $doc->id,
            'doc_verify_' . $doc->id,
            ['document_id' => $doc->document_id, 'client_name' => $doc->client_name]
        );

        // Trigger polite low-balance reminder email alert if points <= low_point_threshold
        $lowThreshold = (int)\App\Models\Setting::get('low_point_threshold', 20000);
        if ($user->points <= $lowThreshold) {
            $alertMsg = "\n======================================================\n";
            $alertMsg .= "[ALERT EMAIL TOP-UP REMINDER SENT TO {$user->email}]:\n";
            $alertMsg .= "Halo {$user->name},\n";
            $alertMsg .= "Demi kelancaran penggunaan layanan verifikasi dokumen IPPTI, mohon untuk melakukan pengisian ulang (top-up) poin saldo Anda. Saldo poin Anda saat ini tersisa " . number_format($user->points, 0, ',', '.') . " Poin.\n";
            $alertMsg .= "======================================================\n";
            error_log($alertMsg);
        }

        \App\Models\AuditLog::log('CREATE_DOCUMENT', Document::class, $doc->id, null, $doc->toArray());

        return redirect("/admin")->with(
            "success",
            "Dokumen terjemahan baru berhasil disimpan! (Saldo Poin berkurang 1.000 Poin, sisa: " . number_format($user->points, 0, ',', '.') . " Poin)",
        );
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Akses ditolak.');
        }

        if (!$user->isVerifiedTranslator()) {
            return redirect('/admin')->withErrors([
                'verification' => 'Akun Anda belum diverifikasi oleh Pengurus Admin IPPTI.'
            ]);
        }

        if ($user->isMembershipExpired()) {
            return redirect('/admin')->withErrors([
                'membership' => 'Masa aktif keanggotaan tahunan IPPTI Anda telah berakhir (Expired). Silakan lakukan perpanjangan keanggotaan terlebih dahulu.'
            ]);
        }

        $document = Document::findOrFail($id);

        if ($document->translator_id !== $user->id) {
            abort(403, 'Akses ditolak. Anda bukan pemilik dokumen ini.');
        }

        if (!$document->can_be_edited) {
            return redirect('/admin')->withErrors([
                'edit_locked' => $document->edit_lock_reason . ' Jika terdapat kesalahan fatal, silakan gunakan fitur Arsipkan / Batalkan Dokumen lalu daftarkan ulang.'
            ]);
        }

        $request->validate([
            "registration_number" => "nullable|string|max:255",
            "document_date" => "required|date",
            "document_type" => "required|string|max:255",
            "new_document_type" => "nullable|string|max:120",
            "language_pair" => "required|string|max:255",
            "client_name" => "required|string|max:255",
        ]);

        $selectedDocType = trim((string)$request->input('document_type'));
        if ($selectedDocType === '__NEW__') {
            $newDocTypeInput = trim((string)$request->input('new_document_type'));
            if (mb_strlen($newDocTypeInput) < 2) {
                return back()->withErrors([
                    'new_document_type' => 'Silakan masukkan nama tipe dokumen baru (minimal 2 karakter).'
                ])->withInput();
            }
            $docTypeRes = \App\Models\DocumentType::findOrCreateCanonical($newDocTypeInput);
            $finalDocType = $docTypeRes['name'];
            if ($docTypeRes['created']) {
                \App\Models\AuditLog::log('CREATE_DOCUMENT_TYPE_BY_USER', \App\Models\DocumentType::class, $docTypeRes['model']->id, null, $docTypeRes['model']->toArray());
            }
        } else {
            $docTypeRes = \App\Models\DocumentType::findOrCreateCanonical($selectedDocType);
            $finalDocType = $docTypeRes['name'];
        }

        $regNumber = $request->filled("registration_number")
            ? trim($request->registration_number)
            : $document->registration_number;

        // Check if registration number already exists for this translator (REV-08 rule)
        $existsSameTranslator = Document::where('registration_number', $regNumber)
            ->where('translator_id', $user->id)
            ->where('id', '!=', $id)
            ->exists();

        if ($existsSameTranslator) {
            return back()->withErrors(['registration_number' => 'Nomor registrasi sudah terdaftar untuk akun Penerjemah Anda. Silakan ubah secara manual.'])->withInput();
        }

        // Enforce strict SK language direction restriction for Sworn Translators
        $finalLangPair = trim($request->language_pair);
        if ($user->role === 'TRANSLATOR') {
            $allowedPairs = $user->allowedLanguagePairs();
            if (empty($allowedPairs)) {
                return back()->withErrors([
                    'language_pair' => 'Profil Anda belum memiliki arah bahasa SK Kemenkum RI yang terdaftar. Silakan ajukan perubahan arah bahasa di menu Profil.'
                ])->withInput();
            }
            $matchedPair = $user->matchAllowedLanguagePair($finalLangPair);
            if ($matchedPair === null) {
                return back()->withErrors([
                    'language_pair' => 'Pasangan bahasa "' . $finalLangPair . '" tidak sesuai dengan arah bahasa SK Kemenkum RI Anda. Anda hanya diizinkan memilih: ' . implode(', ', $allowedPairs) . '.'
                ])->withInput();
            }
            $finalLangPair = $matchedPair;
        }

        $before = $document->toArray();
        $newEditCount = (int) ($document->edit_count ?? 0) + 1;

        $updatePayload = [
            "registration_number" => $regNumber,
            "document_date" => $request->document_date,
            "document_type" => $finalDocType,
            "language_pair" => $finalLangPair,
            "client_name" => trim($request->client_name),
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('documents', 'edit_count')) {
            $updatePayload['edit_count'] = $newEditCount;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('documents', 'last_edited_at')) {
            $updatePayload['last_edited_at'] = now();
        }

        $document->update($updatePayload);
        $document->refresh();

        $after = $document->toArray();

        \App\Models\AuditLog::log('UPDATE_DOCUMENT', Document::class, $document->id, $before, array_merge($after, [
            'edit_count' => $newEditCount,
            'max_edits' => Document::maxEditCount(),
            'client_name_changed' => ($before['client_name'] ?? '') !== $document->client_name,
        ]));

        $maxEdits = Document::maxEditCount();
        $remEdits = $document->remaining_edits;
        $deadlineText = $document->edit_deadline ? $document->edit_deadline->translatedFormat('d M Y, H:i') . ' WIB' : '-';
        $statusMsg = $remEdits > 0
            ? "Dokumen terjemahan berhasil diperbarui! (Edit ke-{$newEditCount} dari {$maxEdits} — tersisa {$remEdits}× edit hingga {$deadlineText})"
            : "Dokumen terjemahan berhasil diperbarui! (Edit ke-{$newEditCount} dari {$maxEdits} — batas maksimal edit telah tercapai, data dokumen kini terkunci permanen.)";

        return redirect("/admin")->with("success", $statusMsg);
    }

    public function archive($id)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Akses ditolak.');
        }

        $document = Document::findOrFail($id);

        if ($document->translator_id !== $user->id) {
            abort(403, 'Akses ditolak. Anda bukan pemilik dokumen ini.');
        }

        $before = $document->toArray();
        $document->delete(); // Soft delete

        \App\Models\AuditLog::log('ARCHIVE_DOCUMENT', Document::class, $document->id, $before, null);

        return redirect("/admin")->with(
            "success",
            "Dokumen terjemahan berhasil diarsipkan!"
        );
    }

    public function toggleQr(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(
                ["success" => false, "error" => "Akses ditolak."],
                403,
            );
        }

        if (!$user->isVerifiedTranslator()) {
            return response()->json(
                ["success" => false, "error" => "Akun Anda belum diverifikasi oleh Admin IPPTI."],
                403,
            );
        }

        $query = Document::withTrashed()->where("id", $id);
        if ($user->role !== "SUPERADMIN") {
            $query->where("translator_id", $user->id);
        }

        $doc = $query->first();
        if (!$doc) {
            return response()->json(
                ["success" => false, "error" => "Dokumen tidak ditemukan."],
                404,
            );
        }

        $before = $doc->toArray();
        $doc->update([
            "is_qr_generated" => !$doc->is_qr_generated,
        ]);
        $after = $doc->toArray();

        \App\Models\AuditLog::log('TOGGLE_QR', Document::class, $doc->id, $before, $after);

        return response()->json(["success" => true]);
    }

    public function importJson(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(
                ["success" => false, "error" => "Akses ditolak."],
                403,
            );
        }

        if (!$user->isVerifiedTranslator()) {
            return response()->json(
                ["success" => false, "error" => "Akun Anda sedang menunggu verifikasi Pengurus Admin IPPTI. Fitur impor dokumen belum aktif."],
                403,
            );
        }

        if ($user->isMembershipExpired()) {
            return response()->json(
                ["success" => false, "error" => "Masa aktif keanggotaan tahunan IPPTI Anda telah berakhir (Expired). Silakan perpanjang keanggotaan terlebih dahulu."],
                403,
            );
        }

        $rows = $request->input("rows");
        if (!is_array($rows) || empty($rows)) {
            return response()->json(
                ["success" => false, "error" => "Data impor kosong."],
                400,
            );
        }

        // Validasi kolom sesuai template
        $firstRow = $rows[0];
        $headers = array_keys($firstRow);
        $hasClientName = false;
        $hasDocType = false;
        $hasLangPair = false;

        foreach ($headers as $header) {
            $h = $this->normalizeKey($header);
            if (in_array($h, ['namaklien', 'namadidokumen', 'clientname', 'klien'])) {
                $hasClientName = true;
            }
            if (in_array($h, ['tipedokumen', 'documenttype', 'tipe'])) {
                $hasDocType = true;
            }
            if (in_array($h, ['arahbahasa', 'pasanganbahasa', 'languagepair', 'bahasa'])) {
                $hasLangPair = true;
            }
        }

        if (!$hasClientName || !$hasDocType || !$hasLangPair) {
            return response()->json([
                'success' => false,
                'error' => 'Format kolom tidak sesuai template. Pastikan file memiliki kolom: Nama di Dokumen, Tipe Dokumen, dan Pasangan Bahasa.'
            ], 400);
        }

        $importedCount = 0;

        // Check points balance for batch import (1,000 points per document)
        $totalRequiredPoints = count($rows) * 1000;
        if (($user->points ?? 0) < $totalRequiredPoints) {
            return response()->json([
                'success' => false,
                'error' => 'Saldo Poin Anda tidak mencukupi untuk mengimpor ' . count($rows) . ' dokumen. Dibutuhkan ' . number_format($totalRequiredPoints, 0, ',', '.') . ' Poin, sedangkan saldo poin Anda saat ini: ' . number_format($user->points ?? 0, 0, ',', '.') . ' Poin. Silakan melakukan top-up poin terlebih dahulu.'
            ], 400);
        }

        // Transactional execution (all-or-nothing, REV-22)
        \DB::beginTransaction();
        try {
            foreach ($rows as $index => $row) {
                // Normalize row keys
                $normalizedRow = [];
                foreach ($row as $k => $v) {
                    $normalizedRow[$this->normalizeKey($k)] = $v;
                }

                $regNum = isset($normalizedRow['noregister']) ? trim((string)$normalizedRow['noregister']) : (
                    isset($normalizedRow['noregistrasi']) ? trim((string)$normalizedRow['noregistrasi']) : (
                        isset($normalizedRow['nomorregistrasi']) ? trim((string)$normalizedRow['nomorregistrasi']) : (
                            isset($normalizedRow['registrationnumber']) ? trim((string)$normalizedRow['registrationnumber']) : ''
                        )
                    )
                );
                if (empty($regNum)) {
                    $regNum = $this->generateRegNumber();
                }

                $rawDate = $normalizedRow['tanggal'] ?? (
                    $normalizedRow['tanggaldokumen'] ?? (
                        $normalizedRow['date'] ?? (
                            $normalizedRow['documentdate'] ?? date('Y-m-d')
                        )
                    )
                );

                $docDate = date(
                    "Y-m-d",
                    is_numeric($rawDate)
                        ? ($rawDate - 25569) * 86400
                        : strtotime(str_replace("/", "-", (string)$rawDate)),
                );

                $docType = isset($normalizedRow['tipedokumen']) ? trim((string)$normalizedRow['tipedokumen']) : (
                    isset($normalizedRow['documenttype']) ? trim((string)$normalizedRow['documenttype']) : (
                        isset($normalizedRow['tipe']) ? trim((string)$normalizedRow['tipe']) : ''
                    )
                );
                
                $langPair = isset($normalizedRow['arahbahasa']) ? trim((string)$normalizedRow['arahbahasa']) : (
                    isset($normalizedRow['pasanganbahasa']) ? trim((string)$normalizedRow['pasanganbahasa']) : (
                        isset($normalizedRow['languagepair']) ? trim((string)$normalizedRow['languagepair']) : (
                            isset($normalizedRow['bahasa']) ? trim((string)$normalizedRow['bahasa']) : ''
                        )
                    )
                );
                
                $clientName = isset($normalizedRow['namaklien']) ? trim((string)$normalizedRow['namaklien']) : (
                    isset($normalizedRow['namadidokumen']) ? trim((string)$normalizedRow['namadidokumen']) : (
                        isset($normalizedRow['clientname']) ? trim((string)$normalizedRow['clientname']) : (
                            isset($normalizedRow['klien']) ? trim((string)$normalizedRow['klien']) : ''
                        )
                    )
                );

                $qrRaw = $normalizedRow['buatkodeqrverifikasi'] ?? (
                    $normalizedRow['isqrgenerated'] ?? 'Ya'
                );
                $generateQr = is_bool($qrRaw)
                    ? $qrRaw
                    : strtolower(trim((string)$qrRaw)) === "ya";

                // Server-side row validation (REV-22)
                $rowNum = $index + 1;
                if (empty($clientName)) {
                    throw new \Exception("Baris {$rowNum}: Nama Klien / Nama di Dokumen wajib diisi.");
                }
                if (empty($docType)) {
                    throw new \Exception("Baris {$rowNum}: Tipe Dokumen wajib diisi.");
                }
                if (empty($langPair)) {
                    throw new \Exception("Baris {$rowNum}: Arah / Pasangan Bahasa wajib diisi.");
                }
                if ($user->role === 'TRANSLATOR') {
                    $allowedPairs = $user->allowedLanguagePairs();
                    if (empty($allowedPairs)) {
                        throw new \Exception("Baris {$rowNum}: Profil Anda belum memiliki arah bahasa SK Kemenkum RI terdaftar. Ajukan penambahan arah bahasa melalui menu Profil.");
                    }
                    $matchedPair = $user->matchAllowedLanguagePair($langPair);
                    if ($matchedPair === null) {
                        throw new \Exception("Baris {$rowNum}: Pasangan bahasa '{$langPair}' tidak sesuai dengan arah bahasa SK Kemenkum RI Anda (diizinkan: " . implode(', ', $allowedPairs) . ").");
                    }
                    $langPair = $matchedPair;
                }
                // Check if registration number already exists for this translator (REV-08 rule)
                $existsSameTranslator = Document::where('registration_number', $regNum)
                    ->where('translator_id', $user->id)
                    ->exists();

                if ($existsSameTranslator) {
                    throw new \Exception("Baris {$rowNum}: Nomor registrasi '{$regNum}' sudah terdaftar untuk akun Penerjemah Anda. Silakan ubah secara manual.");
                }

                $docId = $this->generateDocumentId();

                $insertData = [
                    "document_id" => $docId,
                    "registration_number" => $regNum,
                    "document_date" => $docDate,
                    "document_type" => $docType,
                    "language_pair" => $langPair,
                    "client_name" => $clientName,
                    "status" => "Selesai",
                    "is_qr_generated" => true,
                    "translator_id" => $user->id,
                ];

                $doc = Document::create($insertData);

                // Record debit mutation in point_transactions ledger per document
                $user->debitPoints(
                    1000,
                    'Potongan Verifikasi Impor Dokumen #' . $doc->document_id . ' (' . $doc->client_name . ')',
                    'document_verification',
                    $doc->id,
                    'doc_verify_' . $doc->id,
                    ['document_id' => $doc->document_id, 'client_name' => $doc->client_name]
                );
                
                // Audit logging (REV-12)
                \App\Models\AuditLog::log('IMPORT_DOCUMENT', Document::class, $doc->id, null, $insertData);

                $importedCount++;
            }
            \DB::commit();

            $lowThreshold = (int)\App\Models\Setting::get('low_point_threshold', 20000);
            if ($importedCount > 0 && $user->points <= $lowThreshold) {
                $alertMsg = "\n======================================================\n";
                $alertMsg .= "[ALERT EMAIL TOP-UP REMINDER SENT TO {$user->email}]:\n";
                $alertMsg .= "Halo {$user->name},\n";
                $alertMsg .= "Demi kelancaran penggunaan layanan verifikasi dokumen IPPTI, mohon untuk melakukan pengisian ulang (top-up) poin saldo Anda. Saldo poin Anda saat ini tersisa " . number_format($user->points, 0, ',', '.') . " Poin.\n";
                $alertMsg .= "======================================================\n";
                error_log($alertMsg);
            }
        } catch (\Exception $e) {
            \DB::rollBack();
            return response()->json([
                "success" => false,
                "error" => $e->getMessage()
            ], 400);
        }

        return response()->json([
            "success" => true,
            "importedCount" => $importedCount,
            "skippedCount" => 0,
            "errors" => [],
            "remainingPoints" => $user->points
        ]);
    }

    public function showPublicVerify($documentId)
    {
        if (strlen($documentId) !== 8) {
            abort(404);
        }

        $document = Document::withTrashed()
            ->where("document_id", $documentId)
            ->with("translator")
            ->first();

        // Exclude admin/superadmin accounts from public verification results (REV-13)
        if ($document && $document->translator && $document->translator->role !== 'TRANSLATOR') {
            $document = null;
        }

        // Ensure translator profile is synchronized with the latest record for the same sk_number
        if ($document && $document->translator && !empty($document->translator->sk_number)) {
            $latestTranslator = \App\Models\User::where('role', 'TRANSLATOR')
                ->where('sk_number', $document->translator->sk_number)
                ->orderByRaw('CASE WHEN no_sk_kemenkum IS NOT NULL AND no_sk_kemenkum != "" THEN 0 ELSE 1 END')
                ->orderBy('updated_at', 'desc')
                ->first();

            if ($latestTranslator) {
                $document->setRelation('translator', $latestTranslator);
            }
        }

        return view("verify", compact("document", "documentId"));
    }

    public function search(Request $request)
    {
        $query = trim($request->input("query"));
        if (empty($query)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(["error" => "Silakan masukkan nomor registrasi atau ID Dokumen."], 400);
            }
            return back()->with(
                "error",
                "Silakan masukkan nomor registrasi atau ID Dokumen.",
            );
        }

        // Endpoint security: require minimal characters in queries (REV-19)
        if (strlen($query) < 3) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(["error" => "Kata kunci pencarian terlalu pendek. Masukkan minimal 3 karakter."], 400);
            }
            return back()->with(
                "error",
                "Kata kunci pencarian terlalu pendek. Masukkan minimal 3 karakter.",
            );
        }

        // 1. First attempt to match exact Document ID (8 characters)
        $docById = Document::withTrashed()
            ->where("document_id", $query)
            ->with('translator')
            ->first();

        if ($docById) {
            if ($docById->translator && $docById->translator->role !== 'TRANSLATOR') {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(["error" => "Dokumen terverifikasi tidak ditemukan."], 404);
                }
                return back()->with("error", "Dokumen terverifikasi tidak ditemukan.");
            }
            if (!$docById->is_qr_generated) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(["error" => "Dokumen ini belum diotorisasi untuk verifikasi publik."], 403);
                }
                return back()->with("error", "Dokumen ini belum diotorisasi untuk verifikasi publik.");
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(["multiple" => false, "redirect" => "/verify/" . $docById->document_id]);
            }
            return redirect("/verify/" . $docById->document_id);
        }

        // 2. Otherwise match by Registration Number, Document Owner Name (client_name), or Document ID
        $docs = Document::withTrashed()
            ->where("is_qr_generated", true)
            ->whereHas('translator', function ($q) {
                $q->where('role', 'TRANSLATOR');
            })
            ->where(function ($q) use ($query) {
                $q->where("registration_number", $query)
                  ->orWhere("registration_number", "LIKE", "%{$query}%")
                  ->orWhere("client_name", "LIKE", "%{$query}%")
                  ->orWhere("document_id", "LIKE", "%{$query}%");
            })
            ->with('translator')
            ->get();

        if ($docs->isEmpty()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(["error" => "Dokumen terverifikasi tidak ditemukan."], 404);
            }
            return back()->with(
                "error",
                "Dokumen terverifikasi tidak ditemukan.",
            );
        }

        if ($docs->count() === 1) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(["multiple" => false, "redirect" => "/verify/" . $docs->first()->document_id]);
            }
            return redirect("/verify/" . $docs->first()->document_id);
        }

        // Return JSON payload for popup modal if AJAX (REV-08)
        if ($request->expectsJson() || $request->ajax()) {
            $formattedDocs = $docs->map(function ($doc) {
                $words = explode(' ', $doc->client_name);
                $maskedName = implode(' ', array_map(function($w) {
                    return strlen($w) <= 1 ? $w : $w[0] . str_repeat('*', strlen($w) - 1);
                }, $words));

                return [
                    'document_id' => $doc->document_id,
                    'document_type' => $doc->document_type,
                    'language_pair' => $doc->language_pair,
                    'client_name' => $maskedName,
                    'document_date' => $doc->document_date ? $doc->document_date->format('d M Y') : '-',
                    'translator' => [
                        'name' => $doc->translator->name,
                        'sk_number' => $doc->translator->sk_number,
                        'profile_picture' => $doc->translator->profile_picture,
                    ]
                ];
            });

            return response()->json([
                'multiple' => true,
                'documents' => $formattedDocs,
                'regNumber' => $query
            ]);
        }

        // 3. Fallback for non-JS / standard form submissions (Disambiguation page)
        $regNumber = $query;
        $documents = $docs;
        return view("verify-disambiguation", compact("documents", "regNumber"));
    }

    /**
     * Export translator's translation documents to Excel (.xlsx) filtered by date range.
     * Supports ?preview=1 to return matching document count as JSON before download.
     */
    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'date_field' => 'nullable|in:document_date,created_at',
            'include_archived' => 'nullable|boolean',
            'preview' => 'nullable|boolean',
        ], [
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;
        $dateField = $validated['date_field'] ?? 'document_date';
        $includeArchived = $request->boolean('include_archived');

        $query = $includeArchived ? Document::withTrashed() : Document::query();

        // Scope strictly to the logged-in translator's own documents
        if ($user->role === 'TRANSLATOR') {
            $query->where('translator_id', $user->id);
        } elseif ($request->filled('translator_id')) {
            $query->where('translator_id', $request->input('translator_id'));
        }

        if ($startDate) {
            if ($dateField === 'created_at') {
                $query->where('created_at', '>=', \Carbon\Carbon::parse($startDate)->startOfDay());
            } else {
                $query->whereDate('document_date', '>=', $startDate);
            }
        }

        if ($endDate) {
            if ($dateField === 'created_at') {
                $query->where('created_at', '<=', \Carbon\Carbon::parse($endDate)->endOfDay());
            } else {
                $query->whereDate('document_date', '<=', $endDate);
            }
        }

        if ($startDate && $endDate) {
            $periodLabel = \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y');
            $periodSlug = \Carbon\Carbon::parse($startDate)->format('Ymd') . '_sd_' . \Carbon\Carbon::parse($endDate)->format('Ymd');
        } elseif ($startDate) {
            $periodLabel = 'Mulai ' . \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y');
            $periodSlug = 'mulai_' . \Carbon\Carbon::parse($startDate)->format('Ymd');
        } elseif ($endDate) {
            $periodLabel = 'Sampai ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y');
            $periodSlug = 'sampai_' . \Carbon\Carbon::parse($endDate)->format('Ymd');
        } else {
            $periodLabel = 'Semua Periode';
            $periodSlug = 'semua_data_' . now()->format('Ymd');
        }

        // Lightweight JSON preview count for the Export Modal
        if ($request->boolean('preview')) {
            $count = (clone $query)->count();
            return response()->json([
                'success' => true,
                'count' => $count,
                'period_label' => $periodLabel,
                'date_field_label' => $dateField === 'created_at' ? 'Tanggal Input Sistem' : 'Tanggal Dokumen',
            ]);
        }

        $documents = $query
            ->with('translator')
            ->orderBy('document_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($documents->isEmpty()) {
            return redirect('/admin')->withErrors([
                'export' => 'Tidak ada data dokumen penerjemahan pada rentang waktu yang dipilih (' . $periodLabel . ').'
            ]);
        }

        $isTranslator = ($user->role === 'TRANSLATOR');
        $dateFieldLabel = $dateField === 'created_at' ? 'Tanggal Input Sistem' : 'Tanggal Dokumen';

        $metaLines = [
            'REKAP DATA DOKUMEN PENERJEMAHAN TERSUMPAH — DOCVERIFY IPPTI',
            $isTranslator
                ? ('Penerjemah: ' . $user->name . ' | No. Anggota IPPTI: ' . ($user->sk_number ?: '-') . ' | No. SK Kemenkum RI: ' . ($user->effective_no_sk ?: '-'))
                : ('Diekspor oleh Pengurus IPPTI: ' . $user->name),
            'Periode (' . $dateFieldLabel . '): ' . $periodLabel . ' | Total Dokumen: ' . $documents->count() . ' | Diunduh: ' . now()->translatedFormat('d F Y H:i') . ' WIB',
        ];

        $headers = [
            'No',
            'ID Dokumen',
            'Nomor Registrasi',
            'Tanggal Dokumen',
            'Nama di Dokumen / Klien',
            'Tipe Dokumen',
            'Arah / Pasangan Bahasa',
            'Status Dokumen',
            'Status QR Verifikasi',
            'Link Verifikasi Publik',
            'Tanggal Input Sistem',
        ];
        $colWidths = [6, 15, 22, 16, 30, 26, 32, 16, 20, 42, 20];

        if (!$isTranslator) {
            array_splice($headers, 1, 0, ['Nama Penerjemah', 'No. Anggota']);
            array_splice($colWidths, 1, 0, [28, 14]);
        }

        $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');
        $rows = [];
        foreach ($documents as $idx => $doc) {
            $statusText = $doc->trashed() ? 'Diarsipkan' : ($doc->status ?: 'Selesai');
            $qrText = $doc->is_qr_generated ? 'Aktif (Terbit)' : 'Nonaktif';
            $verifyUrl = $baseUrl . '/verify/' . $doc->document_id;

            $row = [
                $idx + 1,
                (string)$doc->document_id,
                (string)$doc->registration_number,
                $doc->document_date ? $doc->document_date->format('Y-m-d') : '-',
                (string)$doc->client_name,
                (string)$doc->document_type,
                (string)$doc->language_pair,
                $statusText,
                $qrText,
                $verifyUrl,
                $doc->created_at ? $doc->created_at->format('Y-m-d H:i') : '-',
            ];

            if (!$isTranslator) {
                array_splice($row, 1, 0, [
                    (string)($doc->translator->name ?? '-'),
                    (string)($doc->translator->sk_number ?? '-'),
                ]);
            }

            $rows[] = $row;
        }

        \App\Models\AuditLog::log('EXPORT_DOCUMENTS_EXCEL', Document::class, null, null, [
            'user_id' => $user->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'date_field' => $dateField,
            'include_archived' => $includeArchived,
            'total_rows' => $documents->count(),
        ]);

        $safeUserSlug = Str::slug($user->sk_number ?: $user->name, '_');
        $baseFilename = 'Rekap_Dokumen_IPPTI_' . $safeUserSlug . '_' . $periodSlug;

        $xlsxPath = \App\Support\SimpleXlsxExporter::generateXlsx(
            'Data Dokumen',
            $metaLines,
            $headers,
            $rows,
            $colWidths
        );

        if ($xlsxPath && file_exists($xlsxPath)) {
            return response()->download(
                $xlsxPath,
                $baseFilename . '.xlsx',
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate',
                ]
            )->deleteFileAfterSend(true);
        }

        // Graceful fallback if ZipArchive extension is not available
        $xmlContent = \App\Support\SimpleXlsxExporter::generateSpreadsheetMl(
            'Data Dokumen',
            $metaLines,
            $headers,
            $rows
        );

        return response($xmlContent, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $baseFilename . '.xls"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
