<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Laporan') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Form Laporan --}}
            <div class="bg-white rounded-lg shadow mb-6 p-6">
                <h3 class="text-lg font-semibold mb-4">Generate Laporan</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    {{-- Tipe Laporan --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Laporan</label>
                        <select wire:model.live="reportType" class="w-full border rounded px-3 py-2 text-sm">
                            <option value="summary">Ringkasan Keseluruhan</option>
                            <option value="findings">Temuan Keamanan</option>
                            <option value="uptime">Uptime Domain</option>
                            <option value="domain">Per Domain Detail</option>
                        </select>
                    </div>

                    {{-- Domain (khusus laporan per domain) --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Domain</label>
                        <select wire:model.live="targetId" class="w-full border rounded px-3 py-2 text-sm">
                            <option value="">Semua Domain</option>
                            @foreach($targets as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @if($reportType === 'domain' && !$targetId)
                            <p class="text-xs text-red-500 mt-1">Wajib pilih domain untuk laporan ini.</p>
                        @endif
                    </div>

                    {{-- Dari Tanggal --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Dari Tanggal</label>
                        <input type="date" wire:model.live="dateFrom" class="w-full border rounded px-3 py-2 text-sm">
                    </div>

                    {{-- Sampai Tanggal --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sampai Tanggal</label>
                        <input type="date" wire:model.live="dateTo" class="w-full border rounded px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <button wire:click="generatePreview" 
                            class="bg-blue-600 text-white px-6 py-2 rounded text-sm hover:bg-blue-700 transition"
                            wire:loading.attr="disabled">
                        <span wire:loading.remove>🔍 Generate Preview</span>
                        <span wire:loading>Memproses...</span>
                    </button>

                    @if($generatedAt)
                    <a href="{{ route('reports.export-pdf', ['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'target_id' => $targetId]) }}" 
                       target="_blank"
                       class="bg-red-600 text-white px-4 py-2 rounded text-sm hover:bg-red-700 transition">
                        📄 Export PDF
                    </a>
                    <a href="{{ route('reports.export-excel', ['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'target_id' => $targetId]) }}" 
                       target="_blank"
                       class="bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700 transition">
                        📊 Export Excel
                    </a>
                    @endif
                </div>
            </div>

            {{-- Preview Laporan --}}
            @if($generatedAt && !empty($previewData))
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">{{ $previewData['title'] }}</h3>
                        <p class="text-sm text-gray-500">Periode: {{ $previewData['period'] }}</p>
                        <p class="text-xs text-gray-400">Generasi: {{ $generatedAt }}</p>
                    </div>
                    <span class="text-sm text-gray-500">
                        @if($previewData['type'] === 'summary') 📊 Ringkasan
                        @elseif($previewData['type'] === 'findings') 🔴 Temuan
                        @elseif($previewData['type'] === 'uptime') ✅ Uptime
                        @elseif($previewData['type'] === 'domain') 🏠 Domain @endif
                    </span>
                </div>

                {{-- Summary Stats --}}
                @if(isset($previewData['stats']))
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mb-6">
                    @foreach($previewData['stats'] as $label => $value)
                    <div class="bg-gray-50 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-gray-800">{{ $value }}</div>
                        <div class="text-xs text-gray-500">{{ $label }}</div>
                    </div>
                    @endforeach
                </div>
                @endif

                {{-- Findings Detail --}}
                @if($previewData['type'] === 'findings' && isset($previewData['alerts']))
                <div class="mt-4">
                    <h4 class="font-semibold mb-3">Daftar Temuan ({{ $previewData['alerts']->count() }})</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 text-left">
                                    <th class="px-3 py-2">Domain</th>
                                    <th class="px-3 py-2">Severity</th>
                                    <th class="px-3 py-2">Alert</th>
                                    <th class="px-3 py-2">CWE</th>
                                    <th class="px-3 py-2">Tanggal</th>
                                    <th class="px-3 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previewData['alerts'] as $alert)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-3 py-2">{{ $alert->target->name ?? '-' }}</td>
                                    <td class="px-3 py-2">
                                        <span class="px-2 py-0.5 rounded text-xs font-medium
                                            @if($alert->risk_level === 'High') bg-red-100 text-red-700
                                            @elseif($alert->risk_level === 'Medium') bg-yellow-100 text-yellow-700
                                            @else bg-blue-100 text-blue-700 @endif">
                                            {{ $alert->risk_level }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">{{ $alert->alert_name }}</td>
                                    <td class="px-3 py-2 text-xs">{{ $alert->cwe_id ?? '-' }}</td>
                                    <td class="px-3 py-2 text-xs">{{ $alert->created_at->format('d M Y') }}</td>
                                    <td class="px-3 py-2">{{ $alert->status }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Uptime Detail --}}
                @if($previewData['type'] === 'uptime' && isset($previewData['targets']))
                <div class="mt-4">
                    <h4 class="font-semibold mb-3">Detail Uptime per Domain</h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 text-left">
                                    <th class="px-3 py-2">Domain</th>
                                    <th class="px-3 py-2">Total Check</th>
                                    <th class="px-3 py-2">Error</th>
                                    <th class="px-3 py-2">Uptime</th>
                                    <th class="px-3 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previewData['targets'] as $item)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-3 py-2">{{ $item['domain'] }}</td>
                                    <td class="px-3 py-2">{{ $item['total_checks'] }}</td>
                                    <td class="px-3 py-2">{{ $item['errors'] }}</td>
                                    <td class="px-3 py-2 font-medium">{{ $item['uptime_percent'] }}%</td>
                                    <td class="px-3 py-2">
                                        @if($item['uptime_percent'] >= 99)
                                            <span class="text-green-600">✅ Baik</span>
                                        @elseif($item['uptime_percent'] >= 95)
                                            <span class="text-yellow-600">⚠️ Cukup</span>
                                        @else
                                            <span class="text-red-600">❌ Buruk</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                {{-- Domain Detail --}}
                @if($previewData['type'] === 'domain' && isset($previewData['domain']))
                <div class="mt-4">
                    <h4 class="font-semibold mb-3">Detail Domain: {{ $previewData['domain']->name }}</h4>
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <span class="text-xs text-gray-500">URL</span>
                            <p class="text-sm">{{ $previewData['domain']->url }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-gray-500">OPD</span>
                            <p class="text-sm">{{ $previewData['domain']->opd_pemilik ?? 'Tidak diketahui' }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-gray-500">Server</span>
                            <p class="text-sm">{{ $previewData['domain']->server_host ?? 'Tidak diketahui' }}</p>
                        </div>
                        <div>
                            <span class="text-xs text-gray-500">Akses Server</span>
                            <p class="text-sm">{{ $previewData['domain']->has_server_access ? 'Ada' : 'Tidak' }}</p>
                        </div>
                    </div>

                    @if(isset($previewData['recentAlerts']) && $previewData['recentAlerts']->count() > 0)
                    <h5 class="font-medium mt-4 mb-2">Temuan Terbaru</h5>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 text-left">
                                    <th class="px-3 py-2">Severity</th>
                                    <th class="px-3 py-2">Alert</th>
                                    <th class="px-3 py-2">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previewData['recentAlerts'] as $alert)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-3 py-2">
                                        <span class="px-2 py-0.5 rounded text-xs font-medium
                                            @if($alert->risk_level === 'High') bg-red-100 text-red-700
                                            @elseif($alert->risk_level === 'Medium') bg-yellow-100 text-yellow-700
                                            @else bg-blue-100 text-blue-700 @endif">
                                            {{ $alert->risk_level }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2">{{ $alert->alert_name }}</td>
                                    <td class="px-3 py-2 text-xs">{{ $alert->created_at->format('d M Y') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
                @endif
            </div>
            @endif

        </div>
    </div>
</div>