<?php
namespace App\Http\Controllers;

use App\Models\ScanTarget;
use App\Models\UptimeCheck;
use App\Models\ZapAlert;
use App\Models\ZapScanRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function overview()
    {
        $totalDomain = ScanTarget::where('is_active', true)->count();
        $onlineCount = ScanTarget::where('is_active', true)
            ->whereHas('latestUptimeCheck', function ($q) {
                $q->where('http_status', 200)->where('is_error', false);
            })->count();
        
        $highCount = ZapAlert::where('status', 'open')
            ->where('risk_level', 'High')
            ->count();
        
        $bermasalah = ScanTarget::where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('latestUptimeCheck', function ($q2) {
                    $q2->where('is_error', true);
                })->orWhereHas('openAlerts', function ($q2) {
                    $q2->where('risk_level', 'High');
                });
            })->count();
        
        $domains = ScanTarget::where('is_active', true)
            ->with(['latestUptimeCheck', 'openAlerts'])
            ->get()
            ->map(function ($target) {
                $lastCheck = $target->latestUptimeCheck;
                $target->status = $lastCheck ? (
                    $lastCheck->is_error ? 'down' : 'online'
                ) : 'unknown';
                
                $openHigh = $target->openAlerts->where('risk_level', 'High')->count();
                $openMedium = $target->openAlerts->where('risk_level', 'Medium')->count();
                
                if ($openHigh > 0 || $target->status === 'down') {
                    $target->status_color = 'red';
                } elseif ($openMedium > 0) {
                    $target->status_color = 'yellow';
                } elseif ($target->status === 'online') {
                    $target->status_color = 'green';
                } else {
                    $target->status_color = 'gray';
                }
                
                return $target;
            });
        
        // Timeline aktivitas 24 jam terakhir
        $recentActivities = collect();
        
        // Ambil scan terbaru
        $recentScans = ZapScanRun::where('started_at', '>=', now()->subDay())
            ->with('target')
            ->orderBy('started_at', 'desc')
            ->limit(10)
            ->get();
        
        // Ambil notifikasi terbaru
        $recentNotifs = \App\Models\NotificationLog::where('sent_at', '>=', now()->subDay())
            ->with('target')
            ->orderBy('sent_at', 'desc')
            ->limit(10)
            ->get();
        
        return view('dashboard.overview', compact(
            'totalDomain', 'onlineCount', 'bermasalah', 'highCount',
            'domains', 'recentScans', 'recentNotifs'
        ));
    }
}