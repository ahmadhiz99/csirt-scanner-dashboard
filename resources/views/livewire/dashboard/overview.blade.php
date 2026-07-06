<div>
    {{-- Header --}}
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Overview CSIRT-BATARA Scanner') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500">Total Domain</div>
                    <div class="text-3xl font-bold mt-1">{{ $totalDomain }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500">Online ✅</div>
                    <div class="text-3xl font-bold text-green-600 mt-1">{{ $onlineCount }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500">Bermasalah ⚠️</div>
                    <div class="text-3xl font-bold text-red-600 mt-1">{{ $bermasalah }}</div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="text-sm font-medium text-gray-500">Temuan High 🔴</div>
                    <div class="text-3xl font-bold text-red-600 mt-1">{{ $highCount }}</div>
                </div>
            </div>

            {{-- Status Grid --}}
            <div class="bg-white rounded-lg shadow mb-6">
                <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-800">Status Semua Domain</h3>
                    <button wire:click="$refresh" class="text-sm text-blue-600 hover:underline">↻ Refresh</button>
                </div>
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                    @foreach($domains as $domain)
                    <a href="{{ route('domains.detail', $domain['id']) }}" 
                       class="block p-3 rounded-lg border transition cursor-pointer
                              @if($domain['status_color'] === 'green') bg-green-50 border-green-200 hover:bg-green-100
                              @elseif($domain['status_color'] === 'yellow') bg-yellow-50 border-yellow-200 hover:bg-yellow-100
                              @elseif($domain['status_color'] === 'red') bg-red-50 border-red-200 hover:bg-red-100
                              @else bg-gray-50 border-gray-200 hover:bg-gray-100 @endif">
                        <div class="font-medium text-sm truncate">{{ $domain['name'] }}</div>
                        <div class="text-xs text-gray-500 truncate">{{ $domain['url'] }}</div>
                        <div class="mt-2 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full inline-block
                                @if($domain['status_color'] === 'green') bg-green-500
                                @elseif($domain['status_color'] === 'yellow') bg-yellow-500
                                @elseif($domain['status_color'] === 'red') bg-red-500
                                @else bg-gray-400 @endif">
                            </span>
                            <span class="text-xs">
                                @if($domain['status'] === 'online') ✅ Online
                                @elseif($domain['status'] === 'down') ❌ Down
                                @else ⚫ Unknown @endif
                            </span>
                        </div>
                        @if($domain['high_count'] > 0 || $domain['medium_count'] > 0)
                        <div class="mt-1 text-xs">
                            @if($domain['high_count'] > 0) <span class="text-red-600 font-medium">{{ $domain['high_count'] }} High</span> @endif
                            @if($domain['medium_count'] > 0) <span class="text-yellow-600 font-medium">{{ $domain['medium_count'] }} Medium</span> @endif
                        </div>
                        @endif
                    </a>
                    @endforeach
                </div>
            </div>

            {{-- Timeline Aktivitas Terbaru --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Scan Terbaru --}}
                <div class="bg-white rounded-lg shadow">
                    <div class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Scan Terbaru (24 jam)</h3>
                    </div>
                    <div class="p-4 space-y-2 max-h-80 overflow-y-auto">
                        @forelse($recentScans as $scan)
                        <div class="flex items-center justify-between py-2 border-b last:border-0">
                            <div>
                                <span class="text-sm font-medium">{{ $scan['target']['name'] ?? 'Unknown' }}</span>
                                <span class="text-xs ml-2 px-2 py-0.5 rounded 
                                    @if($scan['scan_type'] === 'baseline') bg-blue-100 text-blue-700
                                    @else bg-purple-100 text-purple-700 @endif">
                                    {{ $scan['scan_type'] }}
                                </span>
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ \Carbon\Carbon::parse($scan['started_at'])->diffForHumans() }}
                                @if($scan['status'] === 'completed') ✅ @else ❌ @endif
                            </div>
                        </div>
                        @empty
                        <p class="text-sm text-gray-400">Belum ada scan dalam 24 jam terakhir.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Notifikasi Terbaru --}}
                <div class="bg-white rounded-lg shadow">
                    <div class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Notifikasi Terbaru (24 jam)</h3>
                    </div>
                    <div class="p-4 space-y-2 max-h-80 overflow-y-auto">
                        @forelse($recentNotifs as $notif)
                        <div class="flex items-start gap-2 py-2 border-b last:border-0">
                            <span>
                                @if($notif['notif_type'] === 'downtime') 🔴
                                @elseif($notif['notif_type'] === 'defacement') 🚨
                                @elseif($notif['notif_type'] === 'new_vuln_high') 🔴
                                @elseif($notif['notif_type'] === 'new_vuln_medium') 🟡
                                @elseif($notif['notif_type'] === 'domain_recovered') ✅
                                @else 📘 @endif
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm truncate">{{ $notif['target']['name'] ?? 'Global' }}</p>
                                <p class="text-xs text-gray-500">{{ Str::limit($notif['message'], 100) }}</p>
                            </div>
                            <span class="text-xs text-gray-400 whitespace-nowrap">{{ \Carbon\Carbon::parse($notif['sent_at'])->diffForHumans() }}</span>
                        </div>
                        @empty
                        <p class="text-sm text-gray-400">Belum ada notifikasi dalam 24 jam terakhir.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Alert Distribution Chart --}}
            @if(count($chartAlertData) > 0)
            <div class="bg-white rounded-lg shadow mt-6 p-4">
                <h3 class="text-lg font-semibold mb-4">Distribusi Temuan (30 Hari Terakhir)</h3>
                <canvas id="alertChart" width="400" height="200"></canvas>
            </div>
            @endif

        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('livewire:init', function () {
            const alertData = @json($chartAlertData);
            
            if (Object.keys(alertData).length > 0) {
                const ctx = document.getElementById('alertChart');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: Object.keys(alertData),
                            datasets: [{
                                data: Object.values(alertData),
                                backgroundColor: ['#ef4444', '#eab308', '#3b82f6', '#6b7280'],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: { position: 'bottom' }
                            }
                        }
                    });
                }
            }
        });
    </script>
    @endpush
</div>