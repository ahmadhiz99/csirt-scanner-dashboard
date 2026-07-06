<?php
namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReportExport implements FromCollection, WithHeadings, WithTitle
{
    protected $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        $rows = collect();

        switch ($this->data['type']) {
            case 'summary':
                $rows->push([
                    'Metrik' => 'Nilai',
                    '' => ''
                ]);
                foreach ($this->data['stats'] as $key => $value) {
                    $rows->push([$key, $value]);
                }
                break;

            case 'findings':
                $rows->push([
                    'Domain', 'Severity', 'Alert Name', 'CWE', 'URL', 'Tanggal', 'Status'
                ]);
                foreach ($this->data['alerts'] as $alert) {
                    $rows->push([
                        $alert->target->name ?? '-',
                        $alert->risk_level,
                        $alert->alert_name,
                        $alert->cwe_id ?? '-',
                        $alert->affected_url ?? '-',
                        $alert->created_at->format('d M Y'),
                        $alert->status,
                    ]);
                }
                break;

            case 'uptime':
                $rows->push([
                    'Domain', 'Total Check', 'Error', 'Uptime %', 'Status'
                ]);
                foreach ($this->data['targets'] as $item) {
                    $status = 'Baik';
                    if ($item['uptime_percent'] < 95) $status = 'Buruk';
                    elseif ($item['uptime_percent'] < 99) $status = 'Cukup';
                    
                    $rows->push([
                        $item['domain'],
                        $item['total_checks'],
                        $item['errors'],
                        $item['uptime_percent'],
                        $status,
                    ]);
                }
                break;

            case 'domain':
                $rows->push([
                    'Informasi', 'Nilai'
                ]);
                foreach ($this->data['stats'] as $key => $value) {
                    $rows->push([$key, $value]);
                }
                $rows->push(['', '']);
                $rows->push(['Temuan Terbaru:', '']);
                $rows->push(['Severity', 'Alert', 'Tanggal']);
                foreach ($this->data['recentAlerts'] ?? [] as $alert) {
                    $rows->push([
                        $alert->risk_level,
                        $alert->alert_name,
                        $alert->created_at->format('d M Y'),
                    ]);
                }
                break;
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            [$this->data['title']],
            ['Periode: ' . $this->data['dateFrom'] . ' s/d ' . $this->data['dateTo']],
            ['Dibuat: ' . $this->data['generatedAt']],
            []
        ];
    }

    public function title(): string
    {
        return 'Laporan ' . ucfirst($this->data['type']);
    }
}