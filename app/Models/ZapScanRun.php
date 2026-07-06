<?php
// app/Models/ZapScanRun.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZapScanRun extends Model
{
    protected $fillable = [
        'target_id',
        'started_at',
        'finished_at',
        'status',           // pending, running, completed, failed, timeout
        'scan_type',        // baseline, active
        'total_alerts',
        'high_count',
        'medium_count',
        'low_count',
        'info_count',
        'progress_percent', // ← tambahkan ini
        'current_task',     // ← tambahkan ini
        'zap_session_id',   // ← tambahkan ini
        'error_message',
        'raw_report_path',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'progress_percent' => 'integer',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(ScanTarget::class, 'target_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(ZapAlert::class, 'scan_run_id');
    }

    // Hitung durasi scan
    public function getDurationAttribute()
    {
        if (!$this->started_at) return '-';
        
        $end = $this->finished_at ?? now();
        $minutes = $this->started_at->diffInMinutes($end);
        
        if ($minutes < 1) return 'Kurang dari 1 menit';
        if ($minutes < 60) return "{$minutes} menit";
        
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        return "{$hours} jam {$mins} menit";
    }

    // Status dengan warna
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'completed' => 'green',
            'running' => 'blue',
            'pending' => 'yellow',
            'failed' => 'red',
            'timeout' => 'orange',
            default => 'gray',
        };
    }

    public function getStatusIconAttribute()
    {
        return match($this->status) {
            'completed' => '✅',
            'running' => '🔄',
            'pending' => '⏳',
            'failed' => '❌',
            'timeout' => '⏰',
            default => '❓',
        };
    }

    // Scope untuk scan yang sedang berjalan
    public function scopeRunning($query)
    {
        return $query->whereIn('status', ['pending', 'running']);
    }

    // Scope untuk yang sudah selesai
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}