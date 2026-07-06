<?php
namespace App\Livewire\Dashboard;

use App\Models\ScanTarget;
use App\Models\ZapScanRun;
use App\Models\NotificationLog;
use Livewire\Component;
use Livewire\WithPagination;

class Overview extends Component
{
    use WithPagination;

    public $totalDomain = 0;
    public $onlineCount = 0;
    public $bermasalah = 0;
    public $highCount = 0;
    public $domains = [];
    public $recentScans = [];
    public $recentNotifs = [];
    public $chartUptimeData = [];
    public $chartAlertData = [];

    protected $listeners = ['refreshDashboard' => '$refresh'];

    public function mount()
    {
        $this->loadStats();
        $this->loadDomains();
        $this->loadRecentActivity();
        $this->loadCharts();
    }

    public function loadStats()
    {
        $this->totalDomain = ScanTarget::where('is_active', true)->count();
        
        $this->onlineCount = ScanTarget::where('is_active', true)
            ->whereHas('latestUptimeCheck', function ($q) {
                $q->where('http_status', 200)->where('is_error', false);
            })->count();
        
        $this->highCount = \App\Models\ZapAlert::where('status', 'open')
            ->where('risk_level', 'High')
            ->count();
        
        $this->bermasalah = ScanTarget::where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('latestUptimeCheck', function ($q2) {
                    $q2->where('is_error', true);
                })->orWhereHas('openAlerts', function ($q2) {
                    $q2->where('risk_level', 'High');
                });
            })->count();
    }

    public function loadDomains()
    {
        $this->domains = ScanTarget::where('is_active', true)
            ->with(['latestUptimeCheck', 'openAlerts'])
            ->get()
            ->map(function ($target) {
                return [
                    'id' => $target->id,
                    'name' => $target->name,
                    'url' => $target->url,
                    'status' => $target->status,
                    'status_color' => $target->status_color,
                    'high_count' => $target->openAlerts->where('risk_level', 'High')->count(),
                    'medium_count' => $target->openAlerts->where('risk_level', 'Medium')->count(),
                ];
            })->toArray();
    }

    public function loadRecentActivity()
    {
        $this->recentScans = ZapScanRun::where('started_at', '>=', now()->subDay())
            ->with('target')
            ->orderBy('started_at', 'desc')
            ->limit(10)
            ->get()
            ->toArray();

        $this->recentNotifs = NotificationLog::where('sent_at', '>=', now()->subDay())
            ->with('target')
            ->orderBy('sent_at', 'desc')
            ->limit(10)
            ->get()
            ->toArray();
    }

    public function loadCharts()
    {
        // Data untuk chart overview — total temuan per severity dalam 30 hari
        $this->chartAlertData = \App\Models\ZapAlert::selectRaw('risk_level, COUNT(*) as total')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('risk_level')
            ->pluck('total', 'risk_level')
            ->toArray();
    }

    public function render()
    {
        return view('livewire.dashboard.overview')
        ->layout('layouts.app');
    }
}