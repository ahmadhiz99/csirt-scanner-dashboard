<?php
namespace App\Livewire\ScanHistory;

use App\Models\ZapScanRun;
use App\Models\ScanTarget;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public $filterTargetId = '';
    public $filterScanType = '';
    public $filterStatus = '';
    public $filterDateFrom = '';
    public $filterDateTo = '';

    protected $queryString = [
        'filterTargetId' => ['except' => ''],
        'filterScanType' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterDateFrom' => ['except' => ''],
        'filterDateTo' => ['except' => ''],
    ];

    public function resetFilters()
    {
        $this->reset([
            'filterTargetId', 'filterScanType', 'filterStatus',
            'filterDateFrom', 'filterDateTo'
        ]);
    }

    public function render()
    {
        $query = ZapScanRun::with('target');

        if ($this->filterTargetId) {
            $query->where('target_id', $this->filterTargetId);
        }
        if ($this->filterScanType) {
            $query->where('scan_type', $this->filterScanType);
        }
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }
        if ($this->filterDateFrom) {
            $query->whereDate('started_at', '>=', $this->filterDateFrom);
        }
        if ($this->filterDateTo) {
            $query->whereDate('started_at', '<=', $this->filterDateTo);
        }

        $runs = $query->orderBy('started_at', 'desc')->paginate(20);
        $targets = ScanTarget::where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return view('livewire.scan-history.index', [
            'runs' => $runs,
            'targets' => $targets,
        ])->layout('layouts.app');
    }
}