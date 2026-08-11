<?php

namespace App\Livewire;

use App\Models\ZapScanRun;
use Livewire\Component;
use Livewire\WithPagination;

class ScanDetail extends Component
{
    use WithPagination;

    // Gunakan properti publik untuk menyimpan ID
    public $scanRunId;

    public $showCreateModal = false;

    
    // Atau gunakan model binding langsung
    public ZapScanRun $scanRun;

    public $isRunning = false;
    public $pollInterval = 5000;

    // Selected alert untuk modal
    public $selectedAlert = null;

    protected $listeners = ['refreshScanProgress' => '$refresh'];

    public function mount($scanRunId)
    {
        // Load data
        $this->scanRun = ZapScanRun::with(['target', 'alerts'])->findOrFail($scanRunId);
        $this->scanRunId = $scanRunId;
        $this->isRunning = in_array($this->scanRun->status, ['pending', 'running']);
    }

    public function pollProgress()
    {
        if ($this->isRunning) {
            $this->scanRun->refresh();
            
            if (!in_array($this->scanRun->status, ['pending', 'running'])) {
                $this->isRunning = false;
                $this->dispatch('scanCompleted');
            }
        }
    }

    public function getProgressPercent()
    {
        if ($this->scanRun->status === 'completed') return 100;
        if ($this->scanRun->status === 'failed' || $this->scanRun->status === 'timeout') return 100;
        if ($this->scanRun->progress_percent) return $this->scanRun->progress_percent;
        
        // Fallback: estimasi dari jumlah alert
        $totalAlerts = $this->scanRun->total_alerts ?? 0;
        $avgAlerts = 50;
        return min(95, ($totalAlerts / $avgAlerts) * 100);
    }

    public function viewAlert($alertId)
    {
        $this->selectedAlert = $this->scanRun->alerts()->findOrFail($alertId);
    }

    public function closeAlertModal()
    {
        $this->selectedAlert = null;
    }

    public function markAsFixed($alertId)
    {
        $alert = $this->scanRun->alerts()->findOrFail($alertId);
        $alert->update(['status' => 'fixed']);
        $this->selectedAlert = null;
        $this->dispatch('notify', message: '✅ Temuan ditandai selesai.');
    }

    public function render()
    {
        $alerts = $this->scanRun->alerts()
           // ->orderByRaw("FIELD(risk_level, 'High', 'Medium', 'Low', 'Informational')")
	    ->orderByRaw("
		    CASE risk_level
		        WHEN 'High' THEN 1
		        WHEN 'Medium' THEN 2
		        WHEN 'Low' THEN 3
		        WHEN 'Informational' THEN 4
		        ELSE 5
		    END
		")
            ->paginate(20);

        return view('livewire.scan-detail', [
            'progress' => $this->getProgressPercent(),
            'alerts' => $alerts,
        ])->layout('layouts.app');
    }
}
