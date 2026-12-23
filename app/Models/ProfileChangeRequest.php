<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfileChangeRequest extends Model
{
    protected $fillable = [
        'user_id',
        'old_no_sk_kemenkum',
        'old_tgl_sk',
        'old_language_services',
        'requested_no_sk_kemenkum',
        'requested_tgl_sk',
        'requested_language_services',
        'sk_document_path',
        'notes',
        'status',
        'reviewed_by',
        'reviewed_at',
        'admin_notes',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
