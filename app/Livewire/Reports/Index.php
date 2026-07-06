<?php
namespace App\Livewire\Reports;

use App\Models\ScanTarget;
use App\Models\ZapAlert;
use App\Models\UptimeCheck;
use App\Models\ZapScanRun;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    public $reportType = 'summary';
    public $dateFrom = '';
    public $dateTo = '';
    public $targetId = '';
    public $generatedAt = null;
    public $previewData = [];

    protected $queryString = [
        'reportType' => ['except' => 'summary'],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'targetId' => ['except' => ''],
    ];

    public function mount()
    {
        $this->dateFrom = now()->subMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function generatePreview()
    {
        $this->generatedAt = now()->format('Y-m-d H:i:s');
        
        switch ($this->reportType) {
            case 'summary':
                $this->previewData = $this->generateSummaryReport();
                break;
            case 'findings':
                $this->previewData = $this->generateFindingsReport();
                break;
            case 'uptime':
                $this->previewData = $this->generateUptimeReport();
                break;
            case 'domain':
                $this->previewData = $this->generateDomainReport();
                break;
        }
    }

    protected function generateSummaryReport()
    {
        $query = ScanTarget::where('is_active', true);
        
        if ($this->targetId) {
            $query->where('id', $this->targetId);
        }

        $targets = $query->get();
        $totalOnline = 0;
        $totalDown = 0;
        $totalHigh = 0;
        $totalMedium = 0;
        $totalLow = 0;

        foreach ($targets as $target) {
            $lastCheck = $target->latestUptimeCheck;
            if ($lastCheck && !$lastCheck->is_error) {
                $totalOnline++;
            } elseif ($lastCheck && $lastCheck->is_error) {
                $totalDown++;
            }

            $totalHigh += $target->openAlerts()->where('risk_level', 'High')->count();
            $totalMedium += $target->openAlerts()->where('risk_level', 'Medium')->count();
            $totalLow += $target->openAlerts()->where('risk_level', 'Low')->count();
        }

        $scanCount = ZapScanRun::whereBetween('started_at', [$this->dateFrom, $this->dateTo . ' 23:59:59'])
            ->when($this->targetId, fn($q) => $q->where('target_id', $this->targetId))
            ->count();

        return [
            'title' => 'Laporan Ringkasan CSIRT-BATARA',
            'period' => $this->dateFrom . ' s/d ' . $this->dateTo,
            'stats' => [
                'Total Domain' => $targets->count(),
                'Domain Online' => $totalOnline,
                'Domain Down' => $totalDown,
                'Total Scan' => $scanCount,
                'Temuan High' => $totalHigh,
                'Temuan Medium' => $totalMedium,
                'Temuan Low' => $totalLow,
            ],
            'type' => 'summary'
        ];
    }

    protected function generateFindingsReport()
    {
        $query = ZapAlert::with('target')
            ->whereBetween('created_at', [$this->dateFrom, $this->dateTo . ' 23:59:59'])
            ->where('status', '!=', 'fixed');

        if ($this->targetId) {
            $query->where('target_id', $this->targetId);
        }

        $alerts = $query->orderBy('risk_level', 'desc')->get();

        return [
            'title' => 'Laporan Temuan Keamanan',
            'period' => $this->dateFrom . ' s/d ' . $this->dateTo,
            'alerts' => $alerts,
            'stats' => [
                'Total Temuan' => $alerts->count(),
                'High' => $alerts->where('risk_level', 'High')->count(),
                'Medium' => $alerts->where('risk_level', 'Medium')->count(),
                'Low' => $alerts->where('risk_level', 'Low')->count(),
            ],
            'type' => 'findings'
        ];
    }

    protected function generateUptimeReport()
    {
        $query = UptimeCheck::with('target')
            ->whereBetween('checked_at', [$this->dateFrom, $this->dateTo . ' 23:59:59']);

        if ($this->targetId) {
            $query->where('target_id', $this->targetId);
        }

        $checks = $query->orderBy('checked_at', 'desc')->get();
        $targetUptime = [];

        foreach ($checks->groupBy('target_id') as $targetId => $targetChecks) {
            $total = $targetChecks->count();
            $errors = $targetChecks->where('is_error', true)->count();
            $uptime = $total > 0 ? round(($total - $errors) / $total * 100, 2) : 0;
            
            $target = $targetChecks->first()->target;
            $targetUptime[] = [
                'domain' => $target->name ?? 'Unknown',
                'total_checks' => $total,
                'errors' => $errors,
                'uptime_percent' => $uptime,
            ];
        }

        return [
            'title' => 'Laporan Uptime Domain',
            'period' => $this->dateFrom . ' s/d ' . $this->dateTo,
            'targets' => collect($targetUptime)->sortByDesc('uptime_percent'),
            'stats' => [
                'Total Domain' => count($targetUptime),
                'Uptime >= 99%' => collect($targetUptime)->where('uptime_percent', '>=', 99)->count(),
                'Uptime < 95%' => collect($targetUptime)->where('uptime_percent', '<', 95)->count(),
            ],
            'type' => 'uptime'
        ];
    }

    protected function generateDomainReport()
    {
        if (!$this->targetId) {
            $this->previewData = ['error' => 'Pilih domain terlebih dahulu untuk laporan per domain.'];
            return $this->previewData;
        }

        $target = ScanTarget::with([
            'uptimeChecks' => fn($q) => $q->whereBetween('checked_at', [$this->dateFrom, $this->dateTo . ' 23:59:59']),
            'alerts' => fn($q) => $q->whereBetween('created_at', [$this->dateFrom, $this->dateTo . ' 23:59:59']),
            'scanRuns' => fn($q) => $q->whereBetween('started_at', [$this->dateFrom, $this->dateTo . ' 23:59:59']),
        ])->findOrFail($this->targetId);

        $totalChecks = $target->uptimeChecks->count();
        $errors = $target->uptimeChecks->where('is_error', true)->count();
        $uptime = $totalChecks > 0 ? round(($totalChecks - $errors) / $totalChecks * 100, 2) : 0;

        return [
            'title' => "Laporan Domain: {$target->name}",
            'period' => $this->dateFrom . ' s/d ' . $this->dateTo,
            'domain' => $target,
            'stats' => [
                'URL' => $target->url,
                'Uptime' => $uptime . '%',
                'Total Scan' => $target->scanRuns->count(),
                'Temuan Open' => $target->alerts->where('status', 'open')->count(),
                'Temuan Fixed' => $target->alerts->where('status', 'fixed')->count(),
            ],
            'recentAlerts' => $target->alerts->where('status', 'open')->take(10),
            'type' => 'domain'
        ];
    }

    public function render()
    {
        $targets = ScanTarget::where('is_active', true)->orderBy('name')->pluck('name', 'id');
        
        return view('livewire.reports.index', [
            'targets' => $targets,
        ])->layout('layouts.app');
    }
}