<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detail Scan: {{ $scanRun->target->name ?? 'Unknown' }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ ucfirst($scanRun->scan_type) }} scan 
                    | {{ $scanRun->started_at ? $scanRun->started_at->format('d M Y H:i:s') : '-' }}
                </p>
            </div>
            <a href="{{ route('scan-history') }}" class="text-blue-600 hover:underline text-sm">← Kembali</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Status & Progress --}}
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">
                        @switch($scanRun->status)
                            @case('running') <span class="text-blue-600">🔄 Scan Sedang Berjalan...</span> @break
                            @case('pending') <span class="text-yellow-600">⏳ Dalam Antrian</span> @break
                            @case('completed') <span class="text-green-600">✅ Scan Selesai</span> @break
                            @case('failed') <span class="text-red-600">❌ Scan Gagal</span> @break
                            @case('timeout') <span class="text-orange-600">⏰ Scan Timeout</span> @break
                            @default <span class="text-gray-600">❓ {{ $scanRun->status }}</span>
                        @endswitch
                    </h3>
                    {{-- Di bagian progress, untuk status running --}}
                    @if($scanRun->status === 'running')
                        <div class="relative pt-1">
                            <div class="flex mb-2 items-center justify-between">
                                <div>
                                    <span class="text-xs font-semibold inline-block py-1 px-2 uppercase rounded-full text-blue-600 bg-blue-200">
                                        🔄 Memindai...
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-semibold inline-block text-blue-600">
                                        {{ $progress }}%
                                    </span>
                                </div>
                            </div>
                            <div class="overflow-hidden h-2 mb-4 text-xs flex rounded bg-blue-200">
                                <div style="width: {{ $progress }}%; animation: progress 1s ease-in-out infinite;"
                                    class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500 transition-all duration-500">
                                </div>
                            </div>
                            <p class="text-sm text-gray-600">{{ $scanRun->current_task }}</p>
                        </div>
                        
                        {{-- Auto refresh setiap 2 detik --}}
                        <meta http-equiv="refresh" content="2">
                    @endif
                </div>

                <div class="w-full bg-gray-200 rounded-full h-4 mb-2">
                    <div class="h-4 rounded-full transition-all duration-1000 ease-out
                        @if($scanRun->status === 'completed') bg-green-500
                        @elseif(in_array($scanRun->status, ['failed', 'timeout'])) bg-red-500
                        @else bg-blue-600 @endif"
                        style="width: {{ $progress }}%">
                    </div>
                </div>

                <div class="flex justify-between text-sm text-gray-600 mb-4">
                    <span>{{ $scanRun->current_task ?? ($scanRun->status === 'completed' ? 'Selesai' : 'Menunggu...') }}</span>
                    <span>{{ number_format($progress, 0) }}%</span>
                </div>

                @if(in_array($scanRun->status, ['failed', 'timeout']))
                    <div class="bg-red-50 border border-red-200 rounded p-3 text-sm text-red-700 mb-4">
                        {{ $scanRun->error_message ?? 'Scan gagal tanpa pesan error.' }}
                    </div>
                @endif

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                    <div class="bg-gray-50 rounded p-3 text-center">
                        <div class="text-2xl font-bold text-gray-800">{{ $scanRun->total_alerts ?? 0 }}</div>
                        <div class="text-xs text-gray-500">Total Temuan</div>
                    </div>
                    <div class="bg-red-50 rounded p-3 text-center">
                        <div class="text-2xl font-bold text-red-600">{{ $scanRun->high_count ?? 0 }}</div>
                        <div class="text-xs text-red-500">High</div>
                    </div>
                    <div class="bg-yellow-50 rounded p-3 text-center">
                        <div class="text-2xl font-bold text-yellow-600">{{ $scanRun->medium_count ?? 0 }}</div>
                        <div class="text-xs text-yellow-500">Medium</div>
                    </div>
                    <div class="bg-blue-50 rounded p-3 text-center">
                        <div class="text-2xl font-bold text-blue-600">{{ $scanRun->low_count ?? 0 }}</div>
                        <div class="text-xs text-blue-500">Low</div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4 mt-4 text-sm text-gray-600">
                    <div><span class="font-medium">Mulai:</span> {{ $scanRun->started_at ? $scanRun->started_at->format('H:i:s') : '-' }}</div>
                    <div><span class="font-medium">Selesai:</span> {{ $scanRun->finished_at ? $scanRun->finished_at->format('H:i:s') : '-' }}</div>
                    <div><span class="font-medium">Durasi:</span> {{ $scanRun->duration ?? '-' }}</div>
                </div>
            </div>

            {{-- Daftar Alert --}}
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">📋 Temuan ({{ $alerts->total() }})</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-left">
                                <th class="px-4 py-3">Severity</th>
                                <th class="px-4 py-3">Alert</th>
                                <th class="px-4 py-3 hidden md:table-cell">URL</th>
                                <th class="px-4 py-3 hidden lg:table-cell">CWE</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($alerts as $alert)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($alert->risk_level === 'High') bg-red-100 text-red-700
                                        @elseif($alert->risk_level === 'Medium') bg-yellow-100 text-yellow-700
                                        @elseif($alert->risk_level === 'Low') bg-blue-100 text-blue-700
                                        @else bg-gray-100 text-gray-700 @endif">
                                        {{ $alert->risk_level }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ $alert->alert_name }}
                                    @if($alert->is_new)
                                        <span class="ml-1 text-xs bg-green-100 text-green-700 px-1 rounded">NEW</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs max-w-xs truncate hidden md:table-cell" title="{{ $alert->affected_url }}">
                                    {{ Str::limit($alert->affected_url, 40) ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs hidden lg:table-cell">{{ $alert->cwe_id ? 'CWE-'.$alert->cwe_id : '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($alert->status === 'open') bg-red-100 text-red-700
                                        @elseif($alert->status === 'fixed') bg-green-100 text-green-700
                                        @else bg-gray-100 text-gray-700 @endif">
                                        {{ $alert->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <button wire:click="viewAlert({{ $alert->id }})" class="text-blue-600 hover:underline text-xs">Detail</button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-8 text-gray-500">
                                    @if($scanRun->status === 'running') 🔄 Scan masih berjalan...
                                    @elseif($scanRun->status === 'pending') ⏳ Menunggu antrian...
                                    @else ✅ Tidak ada temuan keamanan. @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $alerts->links() }}</div>
            </div>

        </div>
    </div>

    {{-- Modal Detail Alert --}}
    @if($selectedAlert)
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4" wire:click.self="closeAlertModal">
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full max-h-screen overflow-y-auto">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="text-lg font-semibold">{{ $selectedAlert->alert_name }}</h3>
                    <span class="px-2 py-0.5 rounded text-xs font-medium
                        @if($selectedAlert->risk_level === 'High') bg-red-100 text-red-700
                        @elseif($selectedAlert->risk_level === 'Medium') bg-yellow-100 text-yellow-700
                        @else bg-blue-100 text-blue-700 @endif">
                        {{ $selectedAlert->risk_level }}
                    </span>
                </div>
                <button wire:click="closeAlertModal" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">URL Terdampak</label>
                    <p class="text-sm text-gray-900 break-all bg-gray-50 p-2 rounded">{{ $selectedAlert->affected_url ?? '-' }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <p class="text-sm text-gray-900 bg-gray-50 p-2 rounded">{{ $selectedAlert->description ?? 'Tidak ada deskripsi.' }}</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Rekomendasi Solusi</label>
                    <p class="text-sm text-gray-900 bg-gray-50 p-2 rounded">{{ $selectedAlert->solution ?? 'Tidak ada rekomendasi.' }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Referensi CWE</label>
                        <p class="text-sm">
                            @if($selectedAlert->cwe_id)
                                <a href="https://cwe.mitre.org/data/definitions/{{ $selectedAlert->cwe_id }}.html" target="_blank" class="text-blue-600 hover:underline">CWE-{{ $selectedAlert->cwe_id }}</a>
                            @else - @endif
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <p class="text-sm">{{ $selectedAlert->status }}</p>
                    </div>
                </div>
                @if($selectedAlert->is_new)
                    <div class="bg-green-50 border border-green-200 rounded p-2 text-sm text-green-700">🆕 Temuan baru dari scan terakhir.</div>
                @endif
            </div>

            <div class="flex justify-end gap-2 mt-6 pt-4 border-t">
                @if($selectedAlert->status === 'open')
                <button wire:click="markAsFixed({{ $selectedAlert->id }})" 
                        class="bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700 transition"
                        wire:loading.attr="disabled">
                    <span wire:loading.remove>✅ Tandai Selesai</span>
                    <span wire:loading>Menyimpan...</span>
                </button>
                @endif
                <button wire:click="closeAlertModal" class="bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300 transition">Tutup</button>
            </div>
        </div>
    </div>
    @endif
</div>