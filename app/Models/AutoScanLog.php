<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoScanLog extends Model
{
    protected $fillable = [
        'target_id',
        'scan_run_id',
        'status',
        'total_alerts',
        'high_count',
        'medium_count',
        'low_count',
        'error_message',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(ScanTarget::class);
    }

    public function scanRun(): BelongsTo
    {
        return $this->belongsTo(ZapScanRun::class);
    }
}