<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}" class="text-sm text-blue-600 hover:underline">← Kembali</a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $target->name }}
                </h2>
            </div>
            <div class="flex gap-2">
                <span class="px-3 py-1 rounded-full text-sm font-medium
                    @if($target->latestUptimeCheck && !$target->latestUptimeCheck->is_error) bg-green-100 text-green-700
                    @else bg-red-100 text-red-700 @endif">
                    {{ $target->latestUptimeCheck && !$target->latestUptimeCheck->is_error ? '✅ Online' : '❌ Down' }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            {{-- Informasi Umum --}}
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="p-4 border-b">
                    <h3 class="text-lg font-semibold">Informasi Domain</h3>
                </div>
                <div class="p-4 grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <span class="text-xs text-gray-500">URL</span>
                        <p class="text-sm font-medium"><a href="{{ $target->url }}" target="_blank" class="text-blue-600 hover:underline">{{ $target->url }}</a></p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500">OPD Pemilik</span>
                        <p class="text-sm font-medium">{{ $target->opd_pemilik ?? 'Tidak diketahui' }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500">Server</span>
                        <p class="text-sm font-medium">{{ $target->server_host ?? 'Tidak diketahui' }}</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-500">Akses Server</span>
                        <p class="text-sm font-medium">{{ $target->has_server_access ? '✅ Ada' : '❌ Tidak' }}</p>
                    </div>
                </div>
            </div>

            {{-- Charts --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Uptime 30 Hari</h3>
                        <button wire:click="$refresh" class="text-xs text-blue-600 hover:underline">↻ Refresh</button>
                    </div>
                    <canvas id="uptimeChart" height="200"></canvas>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold">Tren Temuan per Scan</h3>
                        <button wire:click="$refresh" class="text-xs text-blue-600 hover:underline">↻ Refresh</button>
                    </div>
                    <canvas id="trendChart" height="200"></canvas>
                </div>
            </div>

            {{-- Tab navigasi --}}
            <div class="bg-white rounded-lg shadow">
                <div class="border-b">
                    <nav class="flex">
                        <button wire:click="setTab('findings')" 
                            class="px-4 py-3 text-sm font-medium transition
                                {{ $activeTab === 'findings' ? 'border-b-2 border-blue-500 text-blue-600' : 'text-gray-600 hover:text-gray-800' }}">
                            Temuan (@if($target->alerts){{ $target->alerts->where('status', 'open')->count() }}@else 0 @endif)
                        </button>
                        <button wire:click="setTab('history')"
                            class="px-4 py-3 text-sm font-medium transition
                                {{ $activeTab === 'history' ? 'border-b-2 border-blue-500 text-blue-600' : 'text-gray-600 hover:text-gray-800' }}">
                            Riwayat Scan
                        </button>
                        <button wire:click="setTab('uptime')"
                            class="px-4 py-3 text-sm font-medium transition
                                {{ $activeTab === 'uptime' ? 'border-b-2 border-blue-500 text-blue-600' : 'text-gray-600 hover:text-gray-800' }}">
                            Uptime Log
                        </button>
                    </nav>
                </div>

                {{-- Tab Temuan --}}
                @if($activeTab === 'findings')
                <div class="p-4">
                    {{-- Filter --}}
                    <div class="flex gap-3 mb-4">
                        <select wire:model.live="alertFilterRisk" class="border rounded px-3 py-1.5 text-sm">
                            <option value="">Semua Severity</option>
                            <option value="High">High</option>
                            <option value="Medium">Medium</option>
                            <option value="Low">Low</option>
                            <option value="Informational">Informational</option>
                        </select>
                        <select wire:model.live="alertFilterStatus" class="border rounded px-3 py-1.5 text-sm">
                            <option value="">Semua Status</option>
                            <option value="open">Open</option>
                            <option value="acknowledged">Acknowledged</option>
                            <option value="false_positive">False Positive</option>
                            <option value="fixed">Fixed</option>
                        </select>
                        <span class="text-sm text-gray-500 self-center">Ditemukan: {{ $filteredAlerts->total() }}</span>
                    </div>

                    @if($filteredAlerts->count() > 0)
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="pb-2">Severity</th>
                                <th class="pb-2">Nama Alert</th>
                                <th class="pb-2">CWE</th>
                                <th class="pb-2">URL</th>
                                <th class="pb-2">Status</th>
                                <th class="pb-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($filteredAlerts as $alert)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($alert->risk_level === 'High') bg-red-100 text-red-700
                                        @elseif($alert->risk_level === 'Medium') bg-yellow-100 text-yellow-700
                                        @elseif($alert->risk_level === 'Low') bg-blue-100 text-blue-700
                                        @else bg-gray-100 text-gray-700 @endif">
                                        {{ $alert->risk_level }}
                                    </span>
                                </td>
                                <td class="py-2">
                                    <span class="font-medium" title="{{ $alert->description }}">{{ $alert->alert_name }}</span>
                                    @if($alert->is_new) <span class="text-xs bg-red-100 text-red-600 px-1 rounded">NEW</span> @endif
                                </td>
                                <td class="py-2 text-xs">{{ $alert->cwe_id ?? '-' }}</td>
                                <td class="py-2 text-xs max-w-xs truncate">{{ $alert->affected_url }}</td>
                                <td class="py-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($alert->status === 'open') bg-red-50 text-red-600
                                        @elseif($alert->status === 'acknowledged') bg-yellow-50 text-yellow-600
                                        @elseif($alert->status === 'false_positive') bg-gray-50 text-gray-600
                                        @else bg-green-50 text-green-600 @endif">
                                        {{ $alert->status }}
                                    </span>
                                </td>
                                <td class="py-2">
                                    <select wire:change="updateAlertStatus({{ $alert->id }}, $event.target.value)" 
                                            class="text-xs border rounded px-2 py-1">
                                        <option value="open" {{ $alert->status === 'open' ? 'selected' : '' }}>Open</option>
                                        <option value="acknowledged" {{ $alert->status === 'acknowledged' ? 'selected' : '' }}>Acknowledge</option>
                                        <option value="false_positive" {{ $alert->status === 'false_positive' ? 'selected' : '' }}>False Positive</option>
                                        <option value="fixed" {{ $alert->status === 'fixed' ? 'selected' : '' }}>Fixed</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-4">
                        {{ $filteredAlerts->links() }}
                    </div>
                    @else
                    <p class="text-gray-500 text-center py-4">Tidak ada temuan dengan filter ini 🎉</p>
                    @endif
                </div>
                @endif

                {{-- Tab Riwayat Scan --}}
                @if($activeTab === 'history')
                <div class="p-4">
                    @php $scanRuns = $target->scanRuns()->orderBy('started_at', 'desc')->paginate(15); @endphp
                    @if($scanRuns->count() > 0)
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="pb-2">Tanggal</th>
                                <th class="pb-2">Jenis</th>
                                <th class="pb-2">Durasi</th>
                                <th class="pb-2">High</th>
                                <th class="pb-2">Medium</th>
                                <th class="pb-2">Low</th>
                                <th class="pb-2">Info</th>
                                <th class="pb-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($scanRuns as $run)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2">{{ $run->started_at->format('d M Y H:i') }}</td>
                                <td class="py-2">
                                    <span class="px-2 py-0.5 rounded text-xs
                                        @if($run->scan_type === 'baseline') bg-blue-100 text-blue-700
                                        @else bg-purple-100 text-purple-700 @endif">
                                        {{ $run->scan_type }}
                                    </span>
                                </td>
                                <td class="py-2 text-xs">
                                    @if($run->finished_at)
                                        {{ $run->started_at->diffInMinutes($run->finished_at) }} menit
                                    @else - @endif
                                </td>
                                <td class="py-2 text-red-600 font-medium">{{ $run->high_count }}</td>
                                <td class="py-2 text-yellow-600 font-medium">{{ $run->medium_count }}</td>
                                <td class="py-2 text-blue-600 font-medium">{{ $run->low_count }}</td>
                                <td class="py-2 text-gray-600">{{ $run->info_count }}</td>
                                <td class="py-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($run->status === 'completed') bg-green-100 text-green-700
                                        @elseif($run->status === 'failed') bg-red-100 text-red-700
                                        @else bg-yellow-100 text-yellow-700 @endif">
                                        {{ $run->status }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-4">{{ $scanRuns->links() }}</div>
                    @else
                    <p class="text-gray-500 text-center py-4">Belum ada riwayat scan untuk domain ini.</p>
                    @endif
                </div>
                @endif

                {{-- Tab Uptime Log --}}
                @if($activeTab === 'uptime')
                <div class="p-4">
                    @if(count($uptimeLogs) > 0)
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="pb-2">Waktu</th>
                                <th class="pb-2">HTTP Status</th>
                                <th class="pb-2">Response Time</th>
                                <th class="pb-2">Hash Berubah</th>
                                <th class="pb-2">Keyword Mencurigakan</th>
                                <th class="pb-2">Error</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($uptimeLogs as $log)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2 text-xs">{{ \Carbon\Carbon::parse($log['checked_at'])->format('d M Y H:i:s') }}</td>
                                <td class="py-2">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($log['http_status'] >= 200 && $log['http_status'] < 300) bg-green-100 text-green-700
                                        @elseif($log['http_status'] >= 400) bg-red-100 text-red-700
                                        @else bg-gray-100 @endif">
                                        {{ $log['http_status'] ?? 'Timeout' }}
                                    </span>
                                </td>
                                <td class="py-2">{{ $log['response_time_ms'] ? $log['response_time_ms'].' ms' : '-' }}</td>
                                <td class="py-2">{{ $log['content_hash_changed'] ? '✅ Ya' : '❌ Tidak' }}</td>
                                <td class="py-2">{{ $log['suspicious_keyword_found'] ?? '-' }}</td>
                                <td class="py-2">{{ $log['is_error'] ? '❌ Error' : '✅ OK' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @else
                    <p class="text-gray-500 text-center py-4">Belum ada data uptime.</p>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('livewire:init', function () {
            // Uptime Chart
            const uptimeData = @json($uptimeData);
            if (uptimeData.length > 0) {
                const ctx = document.getElementById('uptimeChart');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: uptimeData.map(d => d.date),
                            datasets: [{
                                label: 'Uptime %',
                                data: uptimeData.map(d => d.uptime),
                                backgroundColor: uptimeData.map(d => 
                                    d.color === 'green' ? '#22c55e' : d.color === 'yellow' ? '#eab308' : '#ef4444'
                                ),
                                borderRadius: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: { min: 0, max: 100, title: { display: true, text: 'Uptime %' } }
                            }
                        }
                    });
                }
            }

            // Trend Chart
            const trendData = @json($trendData);
            if (trendData.length > 0) {
                const ctx = document.getElementById('trendChart');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: trendData.map(d => d.date),
                            datasets: [
                                { 
                                    label: 'High', 
                                    data: trendData.map(d => d.high), 
                                    borderColor: '#ef4444', 
                                    backgroundColor: 'rgba(239,68,68,0.1)', 
                                    tension: 0.3,
                                    fill: true
                                },
                                { 
                                    label: 'Medium', 
                                    data: trendData.map(d => d.medium), 
                                    borderColor: '#eab308', 
                                    backgroundColor: 'rgba(234,179,8,0.1)', 
                                    tension: 0.3,
                                    fill: true
                                },
                                { 
                                    label: 'Low', 
                                    data: trendData.map(d => d.low), 
                                    borderColor: '#3b82f6', 
                                    backgroundColor: 'rgba(59,130,246,0.1)', 
                                    tension: 0.3,
                                    fill: true
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            plugins: { 
                                legend: { position: 'top' } 
                            },
                            scales: {
                                y: { 
                                    beginAtZero: true,
                                    title: { display: true, text: 'Jumlah Temuan' }
                                }
                            }
                        }
                    });
                }
            }
        });
    </script>
    @endpush

    {{-- Toast Notification --}}
    <div wire:transition.opacity.duration.300ms
         x-data="{ show: false, message: '' }"
         x-on:alert-updated.window="show = true; message = $event.detail.message; setTimeout(() => show = false, 3000)"
         x-show="show"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform translate-y-2"
         class="fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50">
        <span x-text="message"></span>
    </div>
</div>