<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                🔄 Bulk Scan Website
            </h2>
            <a href="{{ route('targets') }}" class="text-blue-600 hover:underline text-sm">⬅️ Kembali ke Target</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Panel Pengaturan --}}
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4">📋 Pengaturan Bulk Scan</h3>
                
                <div class="flex items-center gap-4 mb-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" 
                               wire:click="toggleAll"
                               {{ $allSelected ? 'checked' : '' }}
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="text-sm font-medium">Pilih Semua</span>
                    </label>
                    <span class="text-sm text-gray-500">
                        {{ count($selectedTargets) }} dari {{ $targets->count() }} target dipilih
                    </span>
                </div>

                {{-- TOMBOL SCAN --}}
                @if(!$isScanning)
                    <button wire:click="startBulkScan" 
                            wire:loading.attr="disabled"
                            wire:target="startBulkScan"
                            @if(empty($selectedTargets)) disabled @endif
                            class="bg-blue-600 text-white px-6 py-3 rounded text-sm font-semibold 
                                   hover:bg-blue-700 transition
                                   @if(empty($selectedTargets)) opacity-50 cursor-not-allowed @endif">
                        <span wire:loading.remove wire:target="startBulkScan">
                            🚀 Scan {{ count($selectedTargets) }} Website
                        </span>
                        <span wire:loading wire:target="startBulkScan">
                            ⏳ Memulai scan...
                        </span>
                    </button>
                @endif
            </div>

            {{-- Progress Keseluruhan --}}
            @if($isScanning)
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">📊 Progress Keseluruhan</h3>
                    <div class="flex gap-4 text-sm">
                        <span class="text-green-600">✅ {{ $completedCount }} Selesai</span>
                        <span class="text-blue-600">🔄 {{ $runningCount }} Berjalan</span>
                        <span class="text-red-600">❌ {{ $failedCount }} Gagal</span>
                    </div>
                </div>

                <div class="w-full bg-gray-200 rounded-full h-6 mb-2 relative">
                    <div class="h-6 rounded-full transition-all duration-700 ease-out
                                @if($overallProgress == 100) bg-green-500
                                @else bg-blue-500 @endif"
                         style="width: {{ $overallProgress }}%">
                    </div>
                    <span class="absolute inset-0 flex items-center justify-center text-xs font-bold
                                @if($overallProgress > 50) text-white @else text-gray-700 @endif">
                        {{ $overallProgress }}%
                    </span>
                </div>
            </div>
            @endif

            {{-- Daftar Target --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-left">
                                <th class="px-4 py-3 w-12">
                                    @if(!$isScanning)
                                    <input type="checkbox" 
                                           wire:click="toggleAll"
                                           {{ $allSelected ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    @endif
                                </th>
                                <th class="px-4 py-3">Website</th>
                                <th class="px-4 py-3 hidden md:table-cell">URL</th>
                                <th class="px-4 py-3">Status Scan</th>
                                <th class="px-4 py-3">Progress</th>
                                <th class="px-4 py-3 text-center">Temuan</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($targets as $target)
                            <tr class="border-b hover:bg-gray-50 {{ in_array($target->id, $selectedTargets) ? 'bg-blue-50' : '' }}">
                                <td class="px-4 py-3">
                                    @if(!$isScanning)
                                    <input type="checkbox" 
                                           wire:click="toggleTarget({{ $target->id }})"
                                           {{ in_array($target->id, $selectedTargets) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-medium">{{ $target->name }}</td>
                                <td class="px-4 py-3 text-xs text-gray-500 max-w-xs truncate hidden md:table-cell">
                                    {{ $target->url }}
                                </td>
                                <td class="px-4 py-3">
                                    @if(isset($scanStatuses[$target->id]))
                                        @switch($scanStatuses[$target->id])
                                            @case('completed')
                                                <span class="text-green-600 font-medium">✅ Selesai</span>
                                                @break
                                            @case('running')
                                                <span class="text-blue-600 font-medium">🔄 Berjalan</span>
                                                @break
                                            @case('failed')
                                                <span class="text-red-600 font-medium">❌ Gagal</span>
                                                @break
                                            @default
                                                <span class="text-yellow-600 font-medium">⏳ Antrian</span>
                                        @endswitch
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if(isset($scanStatuses[$target->id]) && isset($scanResults[$target->id]))
                                        @php
                                            $scanRun = \App\Models\ZapScanRun::find($scanResults[$target->id]);
                                        @endphp
                                        @if($scanRun)
                                        <div>
                                            <div class="w-full bg-gray-200 rounded-full h-3 relative">
                                                <div class="h-3 rounded-full transition-all duration-700 ease-out
                                                    @if($scanRun->status === 'completed') bg-green-500
                                                    @elseif($scanRun->status === 'failed') bg-red-500
                                                    @else bg-blue-500 @endif"
                                                    style="width: {{ $scanRun->progress_percent ?? 0 }}%">
                                                </div>
                                                @if($scanRun->progress_percent > 0)
                                                <span class="absolute inset-0 flex items-center justify-center text-xs font-bold
                                                            @if($scanRun->progress_percent > 50) text-white @else text-gray-600 @endif">
                                                    {{ $scanRun->progress_percent ?? 0 }}%
                                                </span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-gray-500 mt-1">
                                                {{ $scanRun->current_task ?? '' }}
                                            </div>
                                        </div>
                                        @endif
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if(isset($scanStatuses[$target->id]) && $scanStatuses[$target->id] === 'completed')
                                        @php
                                            $scanRun = \App\Models\ZapScanRun::find($scanResults[$target->id] ?? null);
                                        @endphp
                                        @if($scanRun && $scanRun->total_alerts > 0)
                                        <div class="flex gap-1 justify-center">
                                            @if($scanRun->high_count > 0)
                                                <span class="bg-red-100 text-red-700 px-1.5 py-0.5 rounded text-xs font-medium">{{ $scanRun->high_count }}H</span>
                                            @endif
                                            @if($scanRun->medium_count > 0)
                                                <span class="bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded text-xs font-medium">{{ $scanRun->medium_count }}M</span>
                                            @endif
                                            @if($scanRun->low_count > 0)
                                                <span class="bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded text-xs font-medium">{{ $scanRun->low_count }}L</span>
                                            @endif
                                        </div>
                                        @else
                                            <span class="text-gray-400 text-xs">0</span>
                                        @endif
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if(isset($scanResults[$target->id]))
                                        <a href="{{ route('scan.detail', $scanResults[$target->id]) }}" 
                                           class="text-blue-600 hover:underline text-xs font-medium">
                                            📋 Detail
                                        </a>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>