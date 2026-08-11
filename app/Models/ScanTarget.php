<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScanTarget extends Model
{
    protected $fillable = [
        'name', 'url', 'opd_pemilik', 'has_server_access',
        'server_host', 'is_active', 'scan_enabled', 'notes'
    ];

    protected $casts = [
        'has_server_access' => 'boolean',
        'is_active' => 'boolean',
        'scan_enabled' => 'boolean',
    ];

    public function uptimeChecks(): HasMany
    {
        return $this->hasMany(UptimeCheck::class, 'target_id');
    }

    public function latestUptimeCheck(): HasOne
    {
        return $this->hasOne(UptimeCheck::class, 'target_id')->latestOfMany('checked_at');
    }

    public function scanRuns(): HasMany
    {
        return $this->hasMany(ZapScanRun::class, 'target_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(ZapAlert::class, 'target_id');
    }

    public function openAlerts(): HasMany
    {
        return $this->hasMany(ZapAlert::class, 'target_id')->where('status', 'open');
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class, 'target_id');
    }


    public function getStatusAttribute(): string
    {
        $lastCheck = $this->latestUptimeCheck;
        if (!$lastCheck) return 'unknown';
        return $lastCheck->is_error ? 'down' : 'online';
    }


public function getStatusColorAttribute(): string
{
    $highCount = $this->high_count ?? $this->openAlerts()->where('risk_level', 'High')->count();
    $mediumCount = $this->medium_count ?? $this->openAlerts()->where('risk_level', 'Medium')->count();

    if ($highCount > 0 || $this->status === 'down') return 'red';
    if ($mediumCount > 0 || $this->status === 'unknown') return 'yellow';
    if ($this->status === 'online') return 'green';
    return 'gray';
}

/*
    public function getStatusColorAttribute(): string
    {
        $highCount = $this->openAlerts()->where('risk_level', 'High')->count();
        $mediumCount = $this->openAlerts()->where('risk_level', 'Medium')->count();
        
        if ($highCount > 0 || $this->status === 'down') return 'red';
        if ($mediumCount > 0 || $this->status === 'unknown') return 'yellow';
        if ($this->status === 'online') return 'green';
        return 'gray';
    }
*/
}
