<?php
namespace App\Http\Controllers;

use App\Models\ScanTarget;
use App\Models\ZapAlert;
use App\Models\UptimeCheck;
use App\Models\ZapScanRun;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReportExport;

class ReportController extends Controller
{
    public function exportPdf(Request $request)
    {
	ini_set('memory_limit', '512M');
        $data = $this->getReportData($request);
        
        if (isset($data['error'])) {
            return back()->with('error', $data['error']);
        }

        $pdf = Pdf::loadView('exports.report-pdf', $data);
        
        $filename = 'laporan-' . $data['type'] . '-' . now()->format('Ymd-His') . '.pdf';
        
        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $data = $this->getReportData($request);
        
        if (isset($data['error'])) {
            return back()->with('error', $data['error']);
        }

        $filename = 'laporan-' . $data['type'] . '-' . now()->format('Ymd-His') . '.xlsx';
        
        return Excel::download(new ReportExport($data), $filename);
    }

    protected function getReportData(Request $request)
    {
        $reportType = $request->report_type ?? 'summary';
        $dateFrom = $request->date_from ?? now()->subMonth()->format('Y-m-d');
        $dateTo = $request->date_to ?? now()->format('Y-m-d');
        $targetId = $request->target_id;

        switch ($reportType) {
            case 'summary':
                return $this->summaryReportData($dateFrom, $dateTo, $targetId);
            case 'findings':
                return $this->findingsReportData($dateFrom, $dateTo, $targetId);
            case 'uptime':
                return $this->uptimeReportData($dateFrom, $dateTo, $targetId);
            case 'domain':
                return $this->domainReportData($dateFrom, $dateTo, $targetId);
            default:
                return ['error' => 'Tipe laporan tidak valid.'];
        }
    }

    protected function summaryReportData($dateFrom, $dateTo, $targetId)
    {
        // Sama seperti generateSummaryReport di Livewire component
        $query = ScanTarget::where('is_active', true);
        if ($targetId) $query->where('id', $targetId);
        
        $targets = $query->get();
        $totalOnline = 0;
        $totalDown = 0;
        $totalHigh = 0;
        $totalMedium = 0;
        $totalLow = 0;

        foreach ($targets as $target) {
            $lastCheck = $target->latestUptimeCheck;
            if ($lastCheck && !$lastCheck->is_error) $totalOnline++;
            elseif ($lastCheck && $lastCheck->is_error) $totalDown++;
            $totalHigh += $target->openAlerts()->where('risk_level', 'High')->count();
            $totalMedium += $target->openAlerts()->where('risk_level', 'Medium')->count();
            $totalLow += $target->openAlerts()->where('risk_level', 'Low')->count();
        }

        return [
            'title' => 'Laporan Ringkasan CSIRT-BATARA',
            'type' => 'summary',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'stats' => [
                'Total Domain' => $targets->count(),
                'Domain Online' => $totalOnline,
                'Domain Down' => $totalDown,
                'Temuan High' => $totalHigh,
                'Temuan Medium' => $totalMedium,
                'Temuan Low' => $totalLow,
            ]
        ];
    }

    protected function findingsReportData($dateFrom, $dateTo, $targetId)
    {
        $query = ZapAlert::with('target')
            ->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59'])
            ->where('status', '!=', 'fixed');
        
        if ($targetId) $query->where('target_id', $targetId);
        
        $alerts = $query->orderBy('risk_level', 'desc')->get();

        return [
            'title' => 'Laporan Temuan Keamanan',
            'type' => 'findings',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'alerts' => $alerts,
            'stats' => [
                'Total Temuan' => $alerts->count(),
                'High' => $alerts->where('risk_level', 'High')->count(),
                'Medium' => $alerts->where('risk_level', 'Medium')->count(),
                'Low' => $alerts->where('risk_level', 'Low')->count(),
            ]
        ];
    }

    protected function uptimeReportData($dateFrom, $dateTo, $targetId)
    {
        $query = UptimeCheck::with('target')
            ->whereBetween('checked_at', [$dateFrom, $dateTo . ' 23:59:59']);
        
        if ($targetId) $query->where('target_id', $targetId);
        
        $checks = $query->get();
        $targetUptime = [];

        foreach ($checks->groupBy('target_id') as $targetId => $targetChecks) {
            $total = $targetChecks->count();
            $errors = $targetChecks->where('is_error', true)->count();
            $uptime = $total > 0 ? round(($total - $errors) / $total * 100, 2) : 0;
            
            $targetUptime[] = [
                'domain' => $targetChecks->first()->target->name ?? 'Unknown',
                'total_checks' => $total,
                'errors' => $errors,
                'uptime_percent' => $uptime,
            ];
        }

        return [
            'title' => 'Laporan Uptime Domain',
            'type' => 'uptime',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'targets' => collect($targetUptime)->sortByDesc('uptime_percent'),
            'stats' => [
                'Total Domain' => count($targetUptime),
                'Uptime >= 99%' => collect($targetUptime)->where('uptime_percent', '>=', 99)->count(),
                'Uptime < 95%' => collect($targetUptime)->where('uptime_percent', '<', 95)->count(),
            ]
        ];
    }

    protected function domainReportData($dateFrom, $dateTo, $targetId)
    {
        if (!$targetId) {
            return ['error' => 'Pilih domain terlebih dahulu untuk laporan per domain.'];
        }

        $target = ScanTarget::with([
            'uptimeChecks' => fn($q) => $q->whereBetween('checked_at', [$dateFrom, $dateTo . ' 23:59:59']),
            'alerts' => fn($q) => $q->whereBetween('created_at', [$dateFrom, $dateTo . ' 23:59:59']),
            'scanRuns' => fn($q) => $q->whereBetween('started_at', [$dateFrom, $dateTo . ' 23:59:59']),
        ])->findOrFail($targetId);

        $totalChecks = $target->uptimeChecks->count();
        $errors = $target->uptimeChecks->where('is_error', true)->count();
        $uptime = $totalChecks > 0 ? round(($totalChecks - $errors) / $totalChecks * 100, 2) : 0;

        return [
            'title' => "Laporan Domain: {$target->name}",
            'type' => 'domain',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'domain' => $target,
            'stats' => [
                'URL' => $target->url,
                'Uptime' => $uptime . '%',
                'Total Scan' => $target->scanRuns->count(),
                'Temuan Open' => $target->alerts->where('status', 'open')->count(),
                'Temuan Fixed' => $target->alerts->where('status', 'fixed')->count(),
            ],
            'recentAlerts' => $target->alerts->where('status', 'open')->take(10),
        ];
    }
}
