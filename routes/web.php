<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Livewire\Targets\CreateForm;
use App\Services\ZapService;


require __DIR__.'/auth.php';

Route::get('/', function () {
    return redirect('/dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', \App\Livewire\Dashboard\Overview::class)->name('dashboard');
    Route::get('/domains/{target}', \App\Livewire\Dashboard\DetailDomain::class)->name('domains.detail');
    Route::get('/findings', \App\Livewire\Findings\Index::class)->name('findings');
    Route::get('/reports', \App\Livewire\Reports\Index::class)->name('reports');
    Route::get('/reports/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.export-pdf');
    Route::get('/reports/export-excel', [\App\Http\Controllers\ReportController::class, 'exportExcel'])->name('reports.export-excel');
    
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/targets', \App\Livewire\Targets\Index::class)->name('targets');
    Route::get('/targets/create', function () {
        return view('targets.create');
    })->name('targets.create');


    Route::get('/bulk-scan', \App\Livewire\BulkScan::class)->name('bulk-scan');
    Route::get('/scan/{scanRunId}', \App\Livewire\ScanDetail::class)->name('scan.detail');
    Route::get('/scan-history', \App\Livewire\ScanHistory\Index::class)->name('scan-history');
    Route::get('/auto-scan', \App\Livewire\AutoScan::class)->name('auto-scan');
    Route::get('/targets/create', CreateForm::class)->name('targets.create');


    Route::get('/test-zap', function () {
    $zap = app(ZapService::class);
    $result = $zap->checkConnection();
    
    if ($result['success']) {
        return "✅ ZAP terhubung! Versi: " . $result['version'];
    } else {
        return "❌ Gagal: " . $result['error'];
    }
});

});