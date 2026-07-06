<?php

namespace App\Livewire;

use App\Models\AutoScanConfig;
use App\Models\AutoScanLog;
use App\Models\ScanTarget;
use Livewire\Component;

class AutoScan extends Component
{
    public $isEnabled = false;
    public $scheduleTime = '02:00';
    public $selectedTargets = [];
    public $telegramEnabled = false;
    public $telegramBotToken = '';
    public $telegramChatId = '';
    public $logs;
    public $selectedLog = null;

    public function mount()
    {
        $this->loadConfig();
        $this->loadLogs();
    }

    public function loadConfig()
    {
        $config = AutoScanConfig::first();
        if ($config) {
            $this->isEnabled = $config->is_enabled;
            $this->scheduleTime = $config->schedule_time ? substr($config->schedule_time, 0, 5) : '02:00';
            $this->selectedTargets = $config->selected_targets ?? [];
            $this->telegramEnabled = $config->telegram_enabled ?? false;
            $this->telegramBotToken = $config->telegram_bot_token ?? '';
            $this->telegramChatId = $config->telegram_chat_id ?? '';
        } else {
            $this->selectedTargets = ScanTarget::where('is_active', true)->pluck('id')->toArray();
        }
    }

    public function loadLogs()
    {
        $this->logs = AutoScanLog::with('target')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
    }

    public function setEnabled($value)
    {
        $this->isEnabled = $value;
    }

    public function toggleTelegram()
    {
        $this->telegramEnabled = !$this->telegramEnabled;
    }

    public function toggleTarget($id)
    {
        if (in_array($id, $this->selectedTargets)) {
            $this->selectedTargets = array_values(array_diff($this->selectedTargets, [$id]));
        } else {
            $this->selectedTargets[] = $id;
        }
    }

    public function toggleAll()
    {
        $allIds = ScanTarget::where('is_active', true)->pluck('id')->toArray();
        if (count($this->selectedTargets) === count($allIds)) {
            $this->selectedTargets = [];
        } else {
            $this->selectedTargets = $allIds;
        }
    }

    public function getAllSelectedProperty()
    {
        $allIds = ScanTarget::where('is_active', true)->pluck('id')->toArray();
        return count($this->selectedTargets) === count($allIds) && count($allIds) > 0;
    }

    public function save()
    {
        $this->validate([
            'scheduleTime' => 'required|date_format:H:i',
            'selectedTargets' => 'required|array|min:1',
        ]);

        AutoScanConfig::updateOrCreate(
            ['id' => 1],
            [
                'is_enabled' => $this->isEnabled,
                'schedule_time' => $this->scheduleTime . ':00',
                'selected_targets' => $this->selectedTargets,
                'telegram_enabled' => $this->telegramEnabled,
                'telegram_bot_token' => $this->telegramBotToken,
                'telegram_chat_id' => $this->telegramChatId,
            ]
        );

        \Illuminate\Support\Facades\Artisan::call('schedule:clear-cache');

        $this->dispatch('notify', message: '✅ Konfigurasi Auto Scan berhasil disimpan!');
    }

    public function viewLog($logId)
    {
        $this->selectedLog = AutoScanLog::with(['target', 'scanRun'])->find($logId);
    }

    public function closeLog()
    {
        $this->selectedLog = null;
    }

    public function render()
    {
        $targets = ScanTarget::where('is_active', true)->get();

        return view('livewire.auto-scan', [
            'targets' => $targets,
            'logs' => $this->logs,
            'allSelected' => $this->allSelected,
        ])->layout('layouts.app');
    }
}