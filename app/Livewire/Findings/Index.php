<?php
namespace App\Livewire\Findings;

use App\Models\ZapAlert;
use App\Models\ScanTarget;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Validator;

class Index extends Component
{
    use WithPagination;

    // Filters
    public $filterTargetId = '';
    public $filterRiskLevel = '';
    public $filterStatus = '';
    public $filterScanType = '';
    public $filterDateFrom = '';
    public $filterDateTo = '';
    
    // Bulk actions
    public $selectedAlerts = [];
    public $selectAll = false;
    public $bulkStatus = 'acknowledged';

    protected $queryString = [
        'filterTargetId' => ['except' => ''],
        'filterRiskLevel' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterScanType' => ['except' => ''],
        'filterDateFrom' => ['except' => ''],
        'filterDateTo' => ['except' => ''],
    ];

    public function updatedSelectAll()
    {
        if ($this->selectAll) {
            $this->selectedAlerts = $this->getFilteredQuery()->pluck('id')->toArray();
        } else {
            $this->selectedAlerts = [];
        }
    }

    public function updatedSelectedAlerts()
    {
        $this->selectAll = false;
    }

    public function applyFilters()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset([
            'filterTargetId', 'filterRiskLevel', 'filterStatus', 
            'filterScanType', 'filterDateFrom', 'filterDateTo',
            'selectedAlerts', 'selectAll'
        ]);
    }

    public function updateAlertStatus($alertId, $newStatus)
    {
        $alert = ZapAlert::findOrFail($alertId);
        $alert->update(['status' => $newStatus]);
        $this->dispatch('notify', message: 'Status temuan berhasil diperbarui!');
    }

    public function bulkUpdateStatus()
    {
        if (empty($this->selectedAlerts)) {
            $this->dispatch('notify', message: 'Pilih temuan terlebih dahulu!');
            return;
        }

        $count = ZapAlert::whereIn('id', $this->selectedAlerts)
            ->update(['status' => $this->bulkStatus]);
        
        $this->selectedAlerts = [];
        $this->selectAll = false;
        
        $this->dispatch('notify', message: "{$count} temuan berhasil diperbarui menjadi '{$this->bulkStatus}'!");
    }

    protected function getFilteredQuery()
    {
        $query = ZapAlert::with('target');

        if ($this->filterTargetId) {
            $query->where('target_id', $this->filterTargetId);
        }
        if ($this->filterRiskLevel) {
            $query->where('risk_level', $this->filterRiskLevel);
        }
        if ($this->filterStatus) {
            $query->where('status', $this->filterStatus);
        }
        if ($this->filterScanType) {
            $query->whereHas('scanRun', function ($q) {
                $q->where('scan_type', $this->filterScanType);
            });
        }
        if ($this->filterDateFrom) {
            $query->whereDate('created_at', '>=', $this->filterDateFrom);
        }
        if ($this->filterDateTo) {
            $query->whereDate('created_at', '<=', $this->filterDateTo);
        }

        return $query;
    }

    public function render()
    {
        $alerts = $this->getFilteredQuery()
            ->orderBy('risk_level', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        $targets = ScanTarget::where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id');

        return view('livewire.findings.index', [
            'alerts' => $alerts,
            'targets' => $targets,
        ])->layout('layouts.app');
    }
}