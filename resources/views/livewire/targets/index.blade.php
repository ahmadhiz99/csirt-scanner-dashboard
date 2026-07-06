<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                🎯 Manajemen Target Scan
            </h2>
            <div class="flex gap-2">
                
                <button wire:click="$set('csvFile', null)"
                        onclick="document.getElementById('csvInput').click()"
                        class="bg-purple-600 text-white px-4 py-2 rounded text-sm hover:bg-purple-700 transition">
                    📥 Import CSV
                </button>
                <input type="file" id="csvInput" class="hidden" wire:model="csvFile" accept=".csv,.txt">
                
                <a href="/bulk-scan" 
                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200 flex items-center gap-2 text-sm font-medium">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Bulk Scan
                </a>
                
                <a href="{{ route('targets.create') }}"
                    class="bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700 transition inline-flex items-center">
                    + Tambah Target
                </a>

            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                    <span>{{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="ml-auto text-green-700 hover:text-green-900 font-bold">&times;</button>
                </div>
            @endif
            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-2">
                    <span>{{ session('error') }}</span>
                    <button onclick="this.parentElement.remove()" class="ml-auto text-red-700 hover:text-red-900 font-bold">&times;</button>
                </div>
            @endif

            {{-- Filters --}}
            <div class="bg-white rounded-lg shadow p-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Cari Target</label>
                        <input wire:model.live.debounce.300ms="search" type="text"
                               placeholder="Nama atau URL..."
                               class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Filter OPD</label>
                        <select wire:model.live="opdFilter"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua OPD</option>
                            @foreach($opdList as $opd)
                                <option value="{{ $opd }}">{{ $opd }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Akses Server</label>
                        <select wire:model.live="accessFilter"
                                class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Semua</option>
                            <option value="has_access">Punya Akses</option>
                            <option value="no_access">Tidak Punya Akses</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button wire:click="resetFilters"
                                class="w-full bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300 transition">
                            🔄 Reset Filter
                        </button>
                    </div>
                </div>
            </div>

            {{-- CSV Import Progress --}}
            @if($csvFile)
            <div class="bg-white rounded-lg shadow p-4 mb-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="text-sm">📄 File: {{ $csvFile->getClientOriginalName() }}</span>
                        <span class="text-xs text-gray-500">({{ number_format($csvFile->getSize() / 1024, 1) }} KB)</span>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="importCsv"
                                wire:loading.attr="disabled"
                                class="bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700 transition">
                            <span wire:loading.remove>📥 Import Sekarang</span>
                            <span wire:loading>⏳ Mengimport...</span>
                        </button>
                        <button wire:click="$set('csvFile', null)"
                                class="bg-red-600 text-white px-3 py-2 rounded text-sm hover:bg-red-700 transition">
                            ✕
                        </button>
                    </div>
                </div>
                @error('csvFile') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            @endif

            {{-- Tabel Target --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-left">
                                <th class="px-4 py-3 font-medium text-gray-700">No</th>
                                <th class="px-4 py-3 font-medium text-gray-700">Nama Target</th>
                                <th class="px-4 py-3 font-medium text-gray-700 hidden md:table-cell">URL</th>
                                <th class="px-4 py-3 font-medium text-gray-700 hidden lg:table-cell">OPD Pemilik</th>
                                <th class="px-4 py-3 font-medium text-gray-700 hidden lg:table-cell">Server</th>
                                <th class="px-4 py-3 font-medium text-gray-700">Status</th>
                                <th class="px-4 py-3 font-medium text-gray-700">Scan</th>
                                <th class="px-4 py-3 font-medium text-gray-700 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($targets as $index => $target)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-500">{{ $targets->firstItem() + $index }}</td>
                                <td class="px-4 py-3 font-medium">{{ $target->name }}</td>
                                <td class="px-4 py-3 text-xs text-gray-500 max-w-xs truncate hidden md:table-cell" title="{{ $target->url }}">
                                    {{ $target->url }}
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-500 hidden lg:table-cell">
                                    {{ $target->opd_pemilik ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs hidden lg:table-cell">
                                    @if($target->server_host)
                                        <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded">{{ $target->server_host }}</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <button wire:click="toggleActive({{ $target->id }})"
                                            class="px-2 py-0.5 rounded text-xs font-medium transition
                                            @if($target->is_active) bg-green-100 text-green-700 hover:bg-green-200
                                            @else bg-red-100 text-red-700 hover:bg-red-200 @endif">
                                        {{ $target->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3">
                                    <button wire:click="toggleScan({{ $target->id }})"
                                            class="px-2 py-0.5 rounded text-xs font-medium transition
                                            @if($target->scan_enabled) bg-blue-100 text-blue-700 hover:bg-blue-200
                                            @else bg-gray-100 text-gray-500 hover:bg-gray-200 @endif">
                                        {{ $target->scan_enabled ? 'Otomatis' : 'Manual' }}
                                    </button>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        {{-- BUTTON SCAN --}}
                                        <button wire:click="triggerScan({{ $target->id }})"
                                                wire:loading.attr="disabled"
                                                @if(!$target->is_active) disabled @endif
                                                type="button"
                                                class="px-2 py-1 rounded text-xs font-medium transition
                                                @if($target->is_active) bg-green-100 text-green-700 hover:bg-green-200
                                                @else bg-gray-100 text-gray-400 cursor-not-allowed @endif">
                                            <span wire:loading.remove wire:target="triggerScan({{ $target->id }})">
                                                🔍 Scan
                                            </span>
                                            <span wire:loading wire:target="triggerScan({{ $target->id }})">
                                                ⏳
                                            </span>
                                        </button>

                                        {{-- BUTTON EDIT --}}
                                        <button wire:click="openEditModal({{ $target->id }})"
                                                type="button"
                                                class="px-2 py-1 rounded text-xs font-medium bg-yellow-100 text-yellow-700 hover:bg-yellow-200 transition"
                                                title="Edit Target">
                                            ✏️
                                        </button>

                                        {{-- BUTTON DELETE --}}
                                        <button wire:click="deleteTarget({{ $target->id }})"
                                                wire:confirm="Hapus target {{ $target->name }}?"
                                                type="button"
                                                class="px-2 py-1 rounded text-xs font-medium bg-red-100 text-red-700 hover:bg-red-200 transition"
                                                title="Hapus Target">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-12">
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="text-4xl">📭</span>
                                        <p class="text-gray-500 font-medium">Belum ada target scan</p>
                                        <p class="text-gray-400 text-sm">Klik "Tambah Target" untuk menambahkan target pertama</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($targets->hasPages())
                <div class="px-4 py-3 border-t">
                    {{ $targets->links() }}
                </div>
                @endif

                {{-- Info --}}
                <div class="px-4 py-3 bg-gray-50 border-t text-xs text-gray-500">
                    Menampilkan {{ $targets->firstItem() ?? 0 }} - {{ $targets->lastItem() ?? 0 }}
                    dari {{ $targets->total() }} target
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL TAMBAH / EDIT TARGET (1 modal untuk keduanya) --}}
    @if($showModal)
    <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
         x-data="{}"
         wire:key="target-modal">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-auto" @click.away="$wire.closeModal()">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">{{ $modalTitle }}</h3>
                <button wire:click="closeModal"
                        type="button"
                        class="text-gray-400 hover:text-gray-600 transition p-1 hover:bg-gray-100 rounded">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form wire:submit.prevent="save" class="px-6 py-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Nama Target <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                        wire:model="name"
                        class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm @error('name') border-red-500 @enderror"
                        placeholder="Contoh: Portal Utama Kab. Barito Utara">
                    @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        URL Website <span class="text-red-500">*</span>
                    </label>
                    <input type="url"
                        wire:model="url"
                        class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm @error('url') border-red-500 @enderror"
                        placeholder="https://example.com">
                    @error('url') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">OPD Pemilik</label>
                    <input type="text"
                        wire:model="opd_pemilik"
                        class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                        placeholder="Dinas Komunikasi dan Informatika">
                    @error('opd_pemilik') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Server Host</label>
                    <input type="text"
                        wire:model="server_host"
                        class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                        placeholder="192.168.1.1 atau server.domain.com">
                    @error('server_host') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox"
                        wire:model="has_server_access"
                        id="has_access"
                        class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="has_access" class="text-sm font-medium text-gray-700">Punya akses ke server</label>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
                    <textarea wire:model="notes" rows="3"
                            class="w-full border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                            placeholder="Catatan tambahan..."></textarea>
                    @error('notes') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-200">
                    <button type="button" wire:click="closeModal"
                            class="px-4 py-2 bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 rounded-lg transition text-sm font-medium">
                        Batal
                    </button>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 text-white rounded-lg transition flex items-center gap-2 text-sm font-medium
                            @if($isEditing) bg-yellow-500 hover:bg-yellow-600 @else bg-blue-600 hover:bg-blue-700 @endif">
                        @if($isEditing)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span wire:loading.remove>Update Target</span>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                            </svg>
                            <span wire:loading.remove>Simpan Target</span>
                        @endif
                        <span wire:loading>Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>