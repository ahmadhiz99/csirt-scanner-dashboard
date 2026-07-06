<?php

namespace App\Livewire\Targets;

use App\Models\ScanTarget;
use Livewire\Component;

class CreateForm extends Component
{
    public $name = '';
    public $url = '';
    public $opd = '';
    public $server_access = '';
    public $scan_type = 'auto';
    public $is_active = true;

    protected $rules = [
        'name' => 'required|string|max:255',
        'url' => 'required|url|max:500',
        'opd' => 'nullable|string|max:255',
        'server_access' => 'nullable|string|max:255',
        'scan_type' => 'required|in:auto,manual',
        'is_active' => 'boolean',
    ];

    public function save()
    {
        $this->validate();

        ScanTarget::create([
            'name' => $this->name,
            'url' => $this->url,
            'opd' => $this->opd,
            'server_access' => $this->server_access,
            'scan_type' => $this->scan_type,
            'is_active' => $this->is_active,
        ]);

        session()->flash('success', '✅ Target berhasil ditambahkan!');
        
        return redirect()->route('targets');
    }

    public function render()
    {
        return view('livewire.targets.create-form');
    }
}