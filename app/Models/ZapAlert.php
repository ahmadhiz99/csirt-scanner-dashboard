<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZapAlert extends Model
{
    protected $fillable = [
        'scan_run_id', 'target_id', 'alert_name', 'risk_level',
        'confidence', 'affected_url', 'description', 'solution',
        'cwe_id', 'first_seen_run_id', 'is_new', 'status',
        'created_at', 'updated_at' // tambahkan ini jika perlu
    ];

    protected $casts = [
        'is_new' => 'boolean',
        'created_at' => 'datetime', // pastikan ini
        'updated_at' => 'datetime',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(ScanTarget::class, 'target_id');
    }

    public function scanRun(): BelongsTo
    {
        return $this->belongsTo(ZapScanRun::class, 'scan_run_id');
    }
}