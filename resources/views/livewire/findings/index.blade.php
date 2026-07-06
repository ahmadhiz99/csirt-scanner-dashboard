<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Semua Temuan') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            {{-- Filter --}}
            <div class="bg-white rounded-lg shadow mb-6 p-4">
                <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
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
                        <label class="block text-xs text-gray-500 mb-1">Severity</label>
                        <select wire:model.live="filterRiskLevel" class="w-full border rounded px-2 py-1.5 text-sm">
                            <option value="">Semua</option>
                            <option value="High">High</option>
                            <option value="Medium">Medium</option>
                            <option value="Low">Low</option>
                            <option value="Informational">Informational</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Status</label>
                        <select wire:model.live="filterStatus" class="w-full border rounded px-2 py-1.5 text-sm">
                            <option value="">Semua</option>
                            <option value="open">Open</option>
                            <option value="acknowledged">Acknowledged</option>
                            <option value="false_positive">False Positive</option>
                            <option value="fixed">Fixed</option>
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
            <div class="bg-white rounded-lg shadow">
                <div class="p-4 border-b flex items-center justify-between">
                    <h3 class="text-lg font-semibold">
                        Daftar Temuan 
                        <span class="text-sm font-normal text-gray-500">({{ $alerts->total() }} ditemukan)</span>
                    </h3>
                    
                    {{-- Bulk Action --}}
                    @if(count($selectedAlerts) > 0)
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-500">{{ count($selectedAlerts) }} dipilih</span>
                        <select wire:model="bulkStatus" class="border rounded px-2 py-1 text-sm">
                            <option value="acknowledged">Acknowledge</option>
                            <option value="false_positive">False Positive</option>
                            <option value="fixed">Fixed</option>
                        </select>
                        <button wire:click="bulkUpdateStatus" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                            Terapkan
                        </button>
                    </div>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-left">
                                <th class="px-4 py-3 w-10">
                                    <input type="checkbox" wire:model.live="selectAll" class="rounded">
                                </th>
                                <th class="px-4 py-3">Domain</th>
                                <th class="px-4 py-3">Severity</th>
                                <th class="px-4 py-3">Nama Alert</th>
                                <th class="px-4 py-3">CWE</th>
                                <th class="px-4 py-3">URL</th>
                                <th class="px-4 py-3">Pertama Ditemukan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($alerts as $alert)
                            <tr class="border-b hover:bg-gray-50 {{ $alert->is_new ? 'bg-blue-50' : '' }}">
                                <td class="px-4 py-3">
                                    <input type="checkbox" wire:model.live="selectedAlerts" value="{{ $alert->id }}" class="rounded">
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('domains.detail', $alert->target_id) }}" class="text-blue-600 hover:underline">
                                        {{ $alert->target->name ?? '-' }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($alert->risk_level === 'High') bg-red-100 text-red-700
                                        @elseif($alert->risk_level === 'Medium') bg-yellow-100 text-yellow-700
                                        @elseif($alert->risk_level === 'Low') bg-blue-100 text-blue-700
                                        @else bg-gray-100 text-gray-700 @endif">
                                        {{ $alert->risk_level }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <div class="flex items-center gap-1">
                                        <span title="{{ $alert->description }}">{{ $alert->alert_name }}</span>
                                        @if($alert->is_new) 
                                            <span class="bg-red-100 text-red-600 text-xs px-1 rounded">NEW</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-500">{{ $alert->cwe_id ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs max-w-xs truncate" title="{{ $alert->affected_url }}">
                                    {{ $alert->affected_url ?? '-' }}
                                </td>
                                <td class="px-4 py-3">{{ $alert->created_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        @if($alert->status === 'open') bg-red-50 text-red-600
                                        @elseif($alert->status === 'acknowledged') bg-yellow-50 text-yellow-600
                                        @elseif($alert->status === 'false_positive') bg-gray-50 text-gray-600
                                        @else bg-green-50 text-green-600 @endif">
                                        {{ $alert->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <select wire:change="updateAlertStatus({{ $alert->id }}, $event.target.value)" 
                                            class="text-xs border rounded px-2 py-1">
                                        <option value="open" {{ $alert->status === 'open' ? 'selected' : '' }}>Open</option>
                                        <option value="acknowledged" {{ $alert->status === 'acknowledged' ? 'selected' : '' }}>Acknowledge</option>
                                        <option value="false_positive" {{ $alert->status === 'false_positive' ? 'selected' : '' }}>False Positive</option>
                                        <option value="fixed" {{ $alert->status === 'fixed' ? 'selected' : '' }}>Fixed</option>
                                    </select>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-8 text-gray-500">
                                    Tidak ada temuan ditemukan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <div class="p-4">
                    {{ $alerts->links() }}
                </div>
            </div>

        </div>
    </div>

    {{-- Toast Notification --}}
    <div wire:transition.opacity.duration.300ms
         x-data="{ show: false, message: '' }"
         x-on:notify.window="show = true; message = $event.detail.message; setTimeout(() => show = false, 3000)"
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