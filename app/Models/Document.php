<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Document extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'id',
        'document_id',
        'registration_number',
        'document_date',
        'document_type',
        'language_pair',
        'client_name',
        'status',
        'is_qr_generated',
        'edit_count',
        'last_edited_at',
        'translator_id',
    ];

    protected $casts = [
        'document_date' => 'date',
        'is_qr_generated' => 'boolean',
        'edit_count' => 'integer',
        'last_edited_at' => 'datetime',
    ];

    /**
     * Relasi ke User (Penerjemah)
     */
    public function translator()
    {
        return $this->belongsTo(User::class, 'translator_id');
    }

    /**
     * Allowed edit window in days since document registration (created_at).
     * Configurable via Admin Settings, defaults to 7 days.
     */
    public static function editWindowDays(): int
    {
        return max(1, (int) Setting::get('document_edit_window_days', 7));
    }

    /**
     * Maximum number of edits permitted within the edit window.
     * Configurable via Admin Settings, defaults to 3 edits.
     */
    public static function maxEditCount(): int
    {
        return max(1, (int) Setting::get('document_max_edits', 3));
    }

    /**
     * Exact deadline timestamp after which document metadata is permanently locked.
     */
    public function getEditDeadlineAttribute(): ?Carbon
    {
        if (!$this->created_at) {
            return null;
        }
        return $this->created_at->copy()->addDays(static::editWindowDays());
    }

    /**
     * Number of edits already used.
     */
    public function getUsedEditsAttribute(): int
    {
        return max(0, (int) ($this->edit_count ?? 0));
    }

    /**
     * Remaining edit quota.
     */
    public function getRemainingEditsAttribute(): int
    {
        return max(0, static::maxEditCount() - $this->used_edits);
    }

    /**
     * Whether the 7-day edit window has elapsed.
     */
    public function getIsEditExpiredAttribute(): bool
    {
        $deadline = $this->edit_deadline;
        if (!$deadline) {
            return true;
        }
        return now()->greaterThan($deadline);
    }

    /**
     * Whether the maximum edit quota (default 3x) has been exhausted.
     */
    public function getIsEditLimitReachedAttribute(): bool
    {
        return $this->used_edits >= static::maxEditCount();
    }

    /**
     * Single source of truth: can this document still be edited?
     */
    public function getCanBeEditedAttribute(): bool
    {
        if ($this->trashed()) {
            return false;
        }
        return !$this->is_edit_expired && !$this->is_edit_limit_reached;
    }

    /**
     * Human-readable reason when document edit is locked.
     */
    public function getEditLockReasonAttribute(): ?string
    {
        if ($this->trashed()) {
            return 'Dokumen telah diarsipkan/dibatalkan dan tidak dapat diedit kembali.';
        }
        if ($this->is_edit_expired) {
            $deadlineStr = $this->edit_deadline ? $this->edit_deadline->translatedFormat('d M Y, H:i') . ' WIB' : '-';
            return 'Masa edit ' . static::editWindowDays() . ' hari sejak pendaftaran telah berakhir (terkunci permanen sejak ' . $deadlineStr . ').';
        }
        if ($this->is_edit_limit_reached) {
            return 'Batas maksimal ' . static::maxEditCount() . '× edit telah tercapai. Data dokumen kini terkunci permanen demi menjaga keabsahan QR.';
        }
        return null;
    }

    /**
     * Short human-readable remaining time before lock (e.g., "6 hari 14 jam", "5 jam 20 menit").
     */
    public function getEditRemainingTimeLabelAttribute(): string
    {
        $deadline = $this->edit_deadline;
        if (!$deadline || now()->greaterThanOrEqualTo($deadline)) {
            return 'Terkunci';
        }
        $totalMinutes = max(1, (int) now()->diffInMinutes($deadline));
        $days = intdiv($totalMinutes, 1440);
        $hours = intdiv($totalMinutes % 1440, 60);
        $mins = $totalMinutes % 60;

        if ($days > 0) {
            return $hours > 0 ? "{$days} hari {$hours} jam" : "{$days} hari";
        }
        if ($hours > 0) {
            return $mins > 0 ? "{$hours} jam {$mins} menit" : "{$hours} jam";
        }
        return "{$mins} menit";
    }
}
