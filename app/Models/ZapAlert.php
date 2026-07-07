<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZapAlert extends Model
{
    protected $fillable = [
        'scan_run_id',
        'target_id',
        'alert_name',
        'risk_level',
        'confidence',        // ← SEKARANG STRING
        'affected_url',
        'description',
        'solution',
        'evidence',          // ← TAMBAHKAN
        'parameter',         // ← TAMBAHKAN
        'cwe_id',
        'wasc_id',           // ← TAMBAHKAN
        'reference',         // ← TAMBAHKAN
        'first_seen_run_id',
        'is_new',
        'status',
    ];

    // Casting
    protected $casts = [
        'is_new' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relasi
    public function target()
    {
        return $this->belongsTo(ScanTarget::class);
    }

    public function scanRun()
    {
        return $this->belongsTo(ZapScanRun::class, 'scan_run_id');
    }
}