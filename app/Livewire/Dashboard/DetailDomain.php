<?php
namespace App\Livewire\Dashboard;

use App\Models\ScanTarget;
use App\Models\UptimeCheck;
use App\Models\ZapScanRun;
use App\Models\ZapAlert;
use Livewire\Component;
use Illuminate\Support\Facades\DB;

class DetailDomain extends Component
{
    public ScanTarget $target;
    public $uptimeData = [];
    public $trendData = [];
    public $activeTab = 'findings';
    public $uptimeLogs = [];
    
    // Filter untuk findings
    public $alertFilterRisk = '';
    public $alertFilterStatus = 'open';

    public function mount(ScanTarget $target)
    {
        $this->target = $target->load([
            'latestUptimeCheck',
            'uptimeChecks' => function ($q) {
                $q->where('checked_at', '>=', now()->subDays(30))
                  ->orderBy('checked_at', 'asc');
            },
            'scanRuns' => function ($q) {
                $q->where('status', 'completed')
                  ->orderBy('started_at', 'desc')
                  ->limit(30);
            },
            'alerts'
        ]);

        $this->loadUptimeData();
        $this->loadTrendData();
        $this->loadUptimeLogs();
    }

    public function loadUptimeData()
    {
        $this->uptimeData = UptimeCheck::select(
                DB::raw('DATE(checked_at) as check_date'),
                DB::raw('COUNT(*) as total_checks'),
                DB::raw('SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as error_count')
            )
            ->where('target_id', $this->target->id)
            ->where('checked_at', '>=', now()->subDays(30))
            ->groupBy(DB::raw('DATE(checked_at)'))
            ->orderBy('check_date')
            ->get()
            ->map(function ($item) {
                $uptime = $item->total_checks > 0 
                    ? round(($item->total_checks - $item->error_count) / $item->total_checks * 100, 1)
                    : 0;
                return [
                    'date' => $item->check_date,
                    'uptime' => $uptime,
                    'color' => $uptime >= 99 ? 'green' : ($uptime >= 95 ? 'yellow' : 'red')
                ];
            })
            ->toArray();
    }

    public function loadTrendData()
    {
        $this->trendData = ZapScanRun::where('target_id', $this->target->id)
            ->where('status', 'completed')
            ->orderBy('started_at', 'desc')
            ->limit(30)
            ->get()
            ->map(function ($run) {
                return [
                    'date' => $run->started_at->format('Y-m-d H:i'),
                    'high' => $run->high_count,
                    'medium' => $run->medium_count,
                    'low' => $run->low_count
                ];
            })
            ->toArray();
    }

    public function loadUptimeLogs()
    {
        $this->uptimeLogs = UptimeCheck::where('target_id', $this->target->id)
            ->latest('checked_at')
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function updateAlertStatus($alertId, $newStatus)
    {
        $alert = ZapAlert::findOrFail($alertId);
        $alert->update(['status' => $newStatus]);
        
        // Refresh target relasi
        $this->target->load('alerts');
        $this->dispatch('alertUpdated', message: 'Status temuan berhasil diperbarui!');
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function render()
    {
        // Filter alerts based on current filters
        $alertsQuery = $this->target->alerts();
        
        if ($this->alertFilterRisk) {
            $alertsQuery->where('risk_level', $this->alertFilterRisk);
        }
        if ($this->alertFilterStatus) {
            $alertsQuery->where('status', $this->alertFilterStatus);
        } else {
            $alertsQuery->where('status', '!=', 'fixed');
        }
        
        $filteredAlerts = $alertsQuery->orderBy('risk_level', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return view('livewire.dashboard.detail-domain', [
            'filteredAlerts' => $filteredAlerts
        ])->layout('layouts.app');
    }
}