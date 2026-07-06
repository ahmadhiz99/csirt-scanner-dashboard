<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UptimeCheck extends Model
{
    protected $fillable = [
        'target_id', 'checked_at', 'http_status', 'response_time_ms',
        'content_hash', 'content_hash_changed', 'suspicious_keyword_found', 'is_error'
    ];

    protected $casts = [
        'checked_at' => 'datetime',
        'content_hash_changed' => 'boolean',
        'is_error' => 'boolean',
    ];

    public $timestamps = false;

    public function target(): BelongsTo
    {
        return $this->belongsTo(ScanTarget::class, 'target_id');
    }
}