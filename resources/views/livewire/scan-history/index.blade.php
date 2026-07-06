<div>  
    <x-slot name="header">  
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">  
            {{ __('Riwayat Scan') }}  
        </h2>  
    </x-slot>  

    <div class="py-6">  
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">  
            
            {{-- Filter --}}  
            <div class="bg-white rounded-lg shadow mb-6 p-4">  
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">  
                    <div>  
                        <label class="block text-xs text-gray-500 mb-1">Domain</label>  
                        <select wire:model.live="filterTargetId" class="w-full border rounded px-2 py-1.5 text-sm">  
                            <option value="">Semua</option>  
                            @foreach($targets as $id => $name)  
                            <option value="{{ $id }}">{{ $name }}</option>  
                            @endforeach  
                        </select>  
                    </div>  
                    <div>  
                        <label class="block text-xs text-gray-500 mb-1">Jenis Scan</label>  
                        <select wire:model.live="filterScanType" class="w-full border rounded px-2 py-1.5 text-sm">  
                            <option value="">Semua</option>  
                            <option value="baseline">Baseline</option>  
                            <option value="active">Active</option>  
                        </select>  
                    </div>  
                    <div>  
                        <label class="block text-xs text-gray-500 mb-1">Status</label>  
                        <select wire:model.live="filterStatus" class="w-full border rounded px-2 py-1.5 text-sm">  
                            <option value="">Semua</option>  
                            <option value="completed">Completed</option>  
                            <option value="failed">Failed</option>  
                            <option value="timeout">Timeout</option>  
                            <option value="running">Running</option>  
                        </select>  
                    </div>  
                    <div>  
                        <label class="block text-xs text-gray-500 mb-1">Dari</label>  
                        <input type="date" wire:model.live="filterDateFrom" class="w-full border rounded px-2 py-1.5 text-sm">  
                    </div>  
                    <div>  
                        <label class="block text-xs text-gray-500 mb-1">Sampai</label>  
                        <input type="date" wire:model.live="filterDateTo" class="w-full border rounded px-2 py-1.5 text-sm">  
                    </div>  
                </div>  
                <div class="mt-3">  
                    <button wire:click="resetFilters" class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300">  
                        Reset Filter  
                    </button>  
                </div>  
            </div>  

            {{-- Table --}}  
            <div class="bg-white rounded-lg shadow overflow-x-auto">  
                <table class="w-full text-sm">  
                    <thead>  
                        <tr class="bg-gray-50 text-left">  
                            <th class="px-4 py-3">Domain</th>  
                            <th class="px-4 py-3">Jenis</th>  
                            <th class="px-4 py-3">Mulai</th>  
                            <th class="px-4 py-3">Durasi</th>
                            <th class="px-4 py-3">🔴 High</th>
                            <th class="px-4 py-3">🟡 Medium</th>
                            <th class="px-4 py-3">🔵 Low</th>
                            <th class="px-4 py-3">Info</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($runs as $run)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('scan.detail', $run->id) }}" class="text-blue-600 hover:underline font-medium">
                                    {{ $run->target->name ?? 'Unknown' }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs
                                    @if($run->scan_type === 'baseline') bg-blue-100 text-blue-700
                                    @else bg-purple-100 text-purple-700 @endif">
                                    {{ $run->scan_type }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ $run->started_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if($run->finished_at)
                                    {{ $run->started_at->diffInMinutes($run->finished_at) }} menit
                                @else
                                    <span class="text-gray-400">Berlangsung...</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-red-600 font-medium">{{ $run->high_count }}</td>
                            <td class="px-4 py-3 text-yellow-600 font-medium">{{ $run->medium_count }}</td>
                            <td class="px-4 py-3 text-blue-600 font-medium">{{ $run->low_count }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $run->info_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium
                                    @if($run->status === 'completed') bg-green-100 text-green-700
                                    @elseif($run->status === 'failed') bg-red-100 text-red-700
                                    @elseif($run->status === 'running') bg-blue-100 text-blue-700
                                    @else bg-yellow-100 text-yellow-700 @endif">
                                    {{ $run->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if($run->raw_report_path)
                                <a href="{{ asset('storage/'.$run->raw_report_path) }}" target="_blank" 
                                   class="text-blue-600 hover:underline text-xs">
                                    Download
                                </a>
                                @else
                                <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-8 text-gray-500">
                                Belum ada riwayat scan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                
                <div class="p-4">
                    {{ $runs->links() }}
                </div>
            </div>

        </div>
    </div>
</div>