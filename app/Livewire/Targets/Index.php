<?php

namespace App\Livewire\Targets;

use App\Models\ScanTarget;
use App\Models\ZapAlert;
use App\Models\ZapScanRun;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Validator;

class Index extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';
    public $opdFilter = '';
    public $accessFilter = '';
    public $targetId = null;
    public $name = '';
    public $url = '';
    public $opd_pemilik = '';
    public $server_host = '';
    public $has_server_access = false;
    public $notes = '';
    public $csvFile = null;
    public $showModal = false;
    public $modalTitle = 'Tambah Target Baru';
    public $isEditing = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'opdFilter' => ['except' => ''],
        'accessFilter' => ['except' => ''],
    ];

    protected $rules = [
        'name' => 'required|min:3|max:150',
        'url' => 'required|url|max:255|unique:scan_targets,url',
        'opd_pemilik' => 'nullable|max:150',
        'server_host' => 'nullable|max:100',
        'has_server_access' => 'boolean',
        'notes' => 'nullable',
    ];

    public function create()
    {
        return redirect()->route('targets.create');
    }

    public function openCreateModal()
    {
        $this->resetForm();
        $this->showModal = true;
        $this->modalTitle = 'Tambah Target Baru';
        $this->isEditing = false;
    }

    public function openEditModal($id)
    {
        $target = ScanTarget::findOrFail($id);
        $this->targetId = $target->id;
        $this->name = $target->name;
        $this->url = $target->url;
        $this->opd_pemilik = $target->opd_pemilik ?? '';
        $this->server_host = $target->server_host ?? '';
        $this->has_server_access = $target->has_server_access;
        $this->notes = $target->notes ?? '';
        $this->showModal = true;
        $this->modalTitle = 'Edit Target';
        $this->isEditing = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function resetForm()
    {
        $this->reset(['targetId', 'name', 'url', 'opd_pemilik', 'server_host', 'has_server_access', 'notes']);
        $this->resetValidation();
    }

    public function resetFilters()
    {
        $this->reset(['search', 'opdFilter', 'accessFilter']);
    }

    public function save()
    {
        if ($this->isEditing) {
            $this->rules['url'] = 'required|url|max:255|unique:scan_targets,url,' . $this->targetId;
        }
        $this->validate();

        $data = [
            'name' => $this->name,
            'url' => $this->url,
            'opd_pemilik' => $this->opd_pemilik ?: null,
            'server_host' => $this->server_host ?: null,
            'has_server_access' => $this->has_server_access,
            'notes' => $this->notes ?: null,
        ];

        if ($this->isEditing) {
            ScanTarget::findOrFail($this->targetId)->update($data);
            $message = '✏️ Target berhasil diperbarui!';
        } else {
            ScanTarget::create($data);
            $message = '✅ Target berhasil ditambahkan!';
        }

        $this->closeModal();
        session()->flash('success', $message);
    }

    public function deleteTarget($id)
    {
        $target = ScanTarget::findOrFail($id);
        $target->delete();
        session()->flash('success', '🗑️ Target berhasil dihapus.');
    }

    public function toggleActive($id)
    {
        $target = ScanTarget::findOrFail($id);
        $target->update(['is_active' => !$target->is_active]);
        session()->flash('success', "Status aktif {$target->name} diubah.");
    }

    public function toggleScan($id)
    {
        $target = ScanTarget::findOrFail($id);
        $target->update(['scan_enabled' => !$target->scan_enabled]);
        session()->flash('success', "Status scan {$target->name} diubah.");
    }

    // ⚠️ METHOD UNTUK TOMBOL SCAN - TIDAK DIUBAH ⚠️
    public function triggerScan($id)
    {
        $target = ScanTarget::findOrFail($id);
        
        // Cek apakah target aktif
        if (!$target->is_active) {
            session()->flash('error', "⚠️ Target {$target->name} tidak aktif. Aktifkan terlebih dahulu.");
            return;
        }

        // Buat record scan baru
        $scanRun = ZapScanRun::create([
            'target_id' => $target->id,
            'started_at' => now(),
            'status' => 'running',
            'scan_type' => 'baseline',
            'total_alerts' => 0,
            'high_count' => 0,
            'medium_count' => 0,
            'low_count' => 0,
            'info_count' => 0,
            'progress_percent' => 0,
            'current_task' => 'Memulai scan...',
        ]);

        // Jalankan scan langsung (synchronous)
        $this->runScanNow($scanRun);

        session()->flash('success', "✅ Scan selesai untuk {$target->name}");
        
        return redirect()->route('scan.detail', $scanRun->id);
    }

    protected function runScanNow($scanRun)
    {
        $target = $scanRun->target;
        
        try {
            // ✅ PANGGIL ZAP SERVICE
            $zapService = app(\App\Services\ZapService::class);

            // ===== STEP 1: CEK KONEKSI =====
            $scanRun->update([
                'progress_percent' => 5,
                'current_task' => 'Mengecek koneksi ke ZAP...',
            ]);

            $connection = $zapService->checkConnection();
            if (!$connection['success']) {
                $errorMsg = 'Koneksi ke ZAP gagal. Pastikan ZAP sudah berjalan. Detail: ' . $connection['error'];
                throw new \Exception($errorMsg);
            }

            // ===== STEP 2: SPIDER SCAN =====
            $scanRun->update([
                'progress_percent' => 20,
                'current_task' => 'Menjalankan spider scan (menelusuri website)...',
            ]);

            // Validasi URL dulu sebelum scan
            if (!filter_var($target->url, FILTER_VALIDATE_URL)) {
                throw new \Exception("URL target tidak valid: {$target->url}. Pastikan URL diawali http:// atau https://");
            }

            $spiderResult = $zapService->spider($target->url);
            
            if (!$spiderResult['success']) {
                $errorDetail = $spiderResult['error'] ?? 'Tidak ada detail error';
                
                // Deteksi error umum
                if (str_contains($errorDetail, 'not found') || str_contains($errorDetail, '404')) {
                    throw new \Exception("Spider scan gagal: URL {$target->url} tidak dapat dijangkau. Pastikan domain/URL benar dan website aktif.");
                } elseif (str_contains($errorDetail, 'timeout') || str_contains($errorDetail, 'time out')) {
                    throw new \Exception("Spider scan gagal: Koneksi timeout ke {$target->url}. Website mungkin lambat atau tidak merespon.");
                } elseif (str_contains($errorDetail, 'connection refused')) {
                    throw new \Exception("Spider scan gagal: Koneksi ditolak oleh {$target->url}. Mungkin firewall memblokir atau port tidak terbuka.");
                } elseif (str_contains($errorDetail, 'DNS')) {
                    throw new \Exception("Spider scan gagal: Domain {$target->url} tidak ditemukan. Periksa apakah domain sudah benar dan terdaftar di DNS.");
                } else {
                    throw new \Exception("Spider scan gagal: {$errorDetail}");
                }
            }

            // ===== STEP 3: ACTIVE SCAN =====
            $scanRun->update([
                'progress_percent' => 50,
                'current_task' => 'Menjalankan active scan (mencari kerentanan)...',
            ]);

            $activeResult = $zapService->activeScan($target->url);
            
            if (!$activeResult['success']) {
                $errorDetail = $activeResult['error'] ?? 'Tidak ada detail error';
                
                // Deteksi error umum active scan
                if (str_contains($errorDetail, 'URL Not Found') || str_contains($errorDetail, 'not found in the scan tree')) {
                    throw new \Exception("Active scan gagal: URL {$target->url} tidak ditemukan di scan tree. Spider scan mungkin tidak berhasil menelusuri website ini. Periksa apakah website dapat diakses.");
                } elseif (str_contains($errorDetail, 'already exists') || str_contains($errorDetail, 'already being scanned')) {
                    throw new \Exception("Active scan gagal: Target {$target->url} sedang di-scan oleh proses lain. Tunggu hingga selesai.");
                } elseif (str_contains($errorDetail, 'Internal Error')) {
                    throw new \Exception("Active scan gagal: ZAP mengalami error internal saat memindai {$target->url}. Coba restart ZAP.");
                } else {
                    throw new \Exception("Active scan gagal: {$errorDetail}");
                }
            }

            // ===== STEP 4: AMBIL ALERTS =====
            $scanRun->update([
                'progress_percent' => 80,
                'current_task' => 'Mengambil hasil scan dari ZAP...',
            ]);

            $alertsResult = $zapService->getAlerts($target->url);
            
            if (!$alertsResult['success']) {
                $errorDetail = $alertsResult['error'] ?? 'Tidak ada detail error';
                throw new \Exception("Gagal mengambil hasil scan: {$errorDetail}");
            }

            // ===== STEP 5: SIMPAN ALERTS =====
            $alerts = $alertsResult['alerts'];
            $highCount = 0;
            $mediumCount = 0;
            $lowCount = 0;
            $infoCount = 0;

            if (empty($alerts)) {
                // Website aman atau spider tidak menemukan halaman
                $scanRun->update([
                    'progress_percent' => 90,
                    'current_task' => 'Tidak ada kerentanan ditemukan atau website tidak dapat diakses...',
                ]);
            }

            foreach ($alerts as $alert) {
                $risk = $alert['risk'] ?? 'Informational';
                
                match ($risk) {
                    'High' => $highCount++,
                    'Medium' => $mediumCount++,
                    'Low' => $lowCount++,
                    default => $infoCount++,
                };

                ZapAlert::create([
                    'target_id' => $target->id,
                    'scan_run_id' => $scanRun->id,
                    'alert_name' => $alert['name'] ?? 'Unknown',
                    'risk_level' => $risk,
                    'confidence' => $alert['confidence'] ?? 2,
                    'affected_url' => $alert['url'] ?? $target->url,
                    'description' => $alert['description'] ?? '',
                    'solution' => $alert['solution'] ?? '',
                    'parameter' => $alert['param'] ?? '',
                    'evidence' => $alert['evidence'] ?? '',
                    'cwe_id' => $alert['cweid'] ?? '',
                    'wasc_id' => $alert['wascid'] ?? '',
                    'reference' => $alert['reference'] ?? '',
                    'is_new' => true,
                    'status' => 'open',
                ]);
            }

            // ===== STEP 6: SELESAI =====
            $scanRun->update([
                'status' => 'completed',
                'finished_at' => now(),
                'progress_percent' => 100,
                'current_task' => '✅ Scan selesai',
                'total_alerts' => count($alerts),
                'high_count' => $highCount,
                'medium_count' => $mediumCount,
                'low_count' => $lowCount,
                'info_count' => $infoCount,
            ]);

        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            
            // Log error detail untuk debugging
            \Illuminate\Support\Facades\Log::error('ZAP Scan Error', [
                'target_id' => $target->id,
                'target_name' => $target->name,
                'target_url' => $target->url,
                'error' => $errorMessage,
                'scan_run_id' => $scanRun->id,
                'trace' => $e->getTraceAsString(),
            ]);

            // Simpan error ke scan run
            $scanRun->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error_message' => $errorMessage,
                'current_task' => '❌ ' . $errorMessage,
                'progress_percent' => $scanRun->progress_percent ?? 0,
            ]);
        }
    }

    protected function generateDummyAlerts($target): array
    {
        return [
            [
                'name' => 'XSS Reflected',
                'risk' => 'High',
                'cwe' => 79,
                'path' => '/search?q=<script>alert(1)</script>',
                'desc' => 'Reflected XSS ditemukan di parameter search pada halaman pencarian.',
                'solution' => 'Lakukan validasi input dengan filter xss, encode output, dan gunakan Content-Security-Policy header.'
            ],
            [
                'name' => 'SQL Injection',
                'risk' => 'High',
                'cwe' => 89,
                'path' => '/api/users?id=1 OR 1=1',
                'desc' => 'SQL Injection potensial pada parameter id di endpoint API users.',
                'solution' => 'Gunakan parameterized query / prepared statement.'
            ],
            [
                'name' => 'CSRF Token Missing',
                'risk' => 'Medium',
                'cwe' => 352,
                'path' => '/login',
                'desc' => 'Form login tidak memiliki CSRF token yang valid.',
                'solution' => 'Tambahkan CSRF token pada setiap form menggunakan @csrf.'
            ],
            [
                'name' => 'Missing Security Headers',
                'risk' => 'Medium',
                'cwe' => 693,
                'path' => '/',
                'desc' => 'Header keamanan tidak ditemukan: X-Frame-Options, X-Content-Type-Options.',
                'solution' => 'Tambahkan security headers di konfigurasi web server.'
            ],
            [
                'name' => 'Directory Listing Enabled',
                'risk' => 'Low',
                'cwe' => 548,
                'path' => '/assets/',
                'desc' => 'Directory listing aktif pada folder /assets/.',
                'solution' => 'Nonaktifkan directory listing di konfigurasi web server.'
            ],
            [
                'name' => 'Information Disclosure',
                'risk' => 'Low',
                'cwe' => 200,
                'path' => '/',
                'desc' => 'Header X-Powered-By mengungkapkan versi PHP.',
                'solution' => 'Set expose_php = Off di php.ini.'
            ],
            [
                'name' => 'Cookie Without Secure Flag',
                'risk' => 'Low',
                'cwe' => 614,
                'path' => '/login',
                'desc' => 'Session cookie tidak memiliki flag Secure dan HttpOnly.',
                'solution' => 'Set session cookie dengan secure => true dan http_only => true.'
            ],
        ];
    }

    public function importCsv()
    {
        $this->validate([
            'csvFile' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $path = $this->csvFile->getRealPath();
        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        
        $imported = 0;
        $errors = [];

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);
            
            $validator = Validator::make($data, [
                'name' => 'required|max:150',
                'url' => 'required|url|max:255|unique:scan_targets,url',
            ]);

            if ($validator->fails()) {
                $errors[] = 'Baris ' . ($imported + 2) . ': ' . $validator->errors()->first();
                continue;
            }

            ScanTarget::create([
                'name' => $data['name'],
                'url' => $data['url'],
                'opd_pemilik' => $data['opd_pemilik'] ?? null,
                'has_server_access' => ($data['has_server_access'] ?? '0') === '1',
                'server_host' => $data['server_host'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $imported++;
        }
        fclose($handle);

        $message = "Berhasil import {$imported} target.";
        if (!empty($errors)) {
            $message .= " Gagal: " . implode('; ', array_slice($errors, 0, 5));
            if (count($errors) > 5) $message .= ' dan ' . (count($errors) - 5) . ' error lainnya.';
        }

        $this->csvFile = null;
        session()->flash('success', $message);
    }

    public function render()
    {
        $query = ScanTarget::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('url', 'like', '%' . $this->search . '%');
            });
        }
        if ($this->opdFilter) {
            $query->where('opd_pemilik', $this->opdFilter);
        }
        if ($this->accessFilter === 'has_access') {
            $query->where('has_server_access', true);
        } elseif ($this->accessFilter === 'no_access') {
            $query->where('has_server_access', false);
        }

        $targets = $query->orderBy('name')->paginate(20);
        $opdList = ScanTarget::whereNotNull('opd_pemilik')
            ->distinct()
            ->orderBy('opd_pemilik')
            ->pluck('opd_pemilik');

        return view('livewire.targets.index', [
            'targets' => $targets,
            'opdList' => $opdList,
        ])->layout('layouts.app');
    }
}