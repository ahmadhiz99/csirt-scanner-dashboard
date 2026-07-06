<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            ⚙️ Auto Scan Settings
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                {{-- Kolom Kiri: Konfigurasi --}}
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-lg font-semibold mb-4">📋 Konfigurasi Auto Scan</h3>

                        {{-- On/Off Utama dengan Radio Button --}}
                        <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                            <div class="flex items-center gap-4">
                                <span class="text-sm font-semibold text-gray-700 w-32">Auto Scan Harian</span>

                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="autoScanStatus" value="1"
                                           wire:click="setEnabled(true)"
                                           {{ $isEnabled ? 'checked' : '' }}
                                           class="w-4 h-4 text-green-600 border-gray-300 focus:ring-green-500">
                                    <span class="text-sm {{ $isEnabled ? 'font-medium text-green-700' : 'text-gray-800' }}">
                                        ✅ Aktif
                                    </span>
                                </label>

                                <label class="flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="autoScanStatus" value="0"
                                           wire:click="setEnabled(false)"
                                           {{ !$isEnabled ? 'checked' : '' }}
                                           class="w-4 h-4 text-red-600 border-gray-300 focus:ring-red-500">
                                    <span class="text-sm {{ !$isEnabled ? 'font-medium text-red-700' : 'text-gray-800' }}">
                                        ⏸️ Nonaktif
                                    </span>
                                </label>

                                <span class="text-xs text-gray-500 ml-2 border-l pl-3 border-gray-300">
                                    @if($isEnabled)
                                        Scan otomatis setiap hari jam {{ $scheduleTime }}
                                    @else
                                        Pilih "Aktif" untuk menjalankan scan harian otomatis
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- Waktu Schedule --}}
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jam Pelaksanaan</label>
                            <input type="time" wire:model="scheduleTime"
                                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            @error('scheduleTime') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Pilih Target --}}
                        <div class="mb-4">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-sm font-medium text-gray-700">Target Website</label>
                                <label class="flex items-center gap-2 text-sm cursor-pointer">
                                    <input type="checkbox" wire:click="toggleAll"
                                           {{ $allSelected ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    Pilih Semua
                                </label>
                            </div>
                            <div class="border rounded-lg divide-y max-h-60 overflow-y-auto">
                                @foreach($targets as $target)
                                <label class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer">
                                    <input type="checkbox" 
                                           wire:click="toggleTarget({{ $target->id }})"
                                           {{ in_array($target->id, $selectedTargets) ? 'checked' : '' }}
                                           class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <div>
                                        <p class="text-sm font-medium">{{ $target->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $target->url }}</p>
                                    </div>
                                </label>
                                @endforeach
                            </div>
                            @error('selectedTargets') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Tombol Simpan --}}
                        <button wire:click="save" 
                                wire:loading.attr="disabled"
                                class="bg-blue-600 text-white px-6 py-3 rounded text-sm font-semibold hover:bg-blue-700 transition">
                            <span wire:loading.remove wire:target="save">💾 Simpan Konfigurasi</span>
                            <span wire:loading wire:target="save">⏳ Menyimpan...</span>
                        </button>
                    </div>
                </div>

                {{-- Kolom Kanan: Riwayat & Telegram --}}
                <div class="lg:col-span-1">
                    {{-- Riwayat Auto Scan --}}
                    <div class="bg-white rounded-lg shadow p-6 mb-6">
                        <h3 class="text-lg font-semibold mb-4">📊 Riwayat Auto Scan</h3>
                        
                        @if($logs->isEmpty())
                            <div class="text-center py-8">
                                <p class="text-4xl mb-2">📭</p>
                                <p class="text-gray-500 text-sm">Belum ada riwayat</p>
                                <p class="text-gray-400 text-xs mt-1">Riwayat akan muncul setelah scan berjalan</p>
                            </div>
                        @else
                            <div class="space-y-3 max-h-96 overflow-y-auto">
                                @foreach($logs as $log)
                                <div class="border rounded-lg p-3 cursor-pointer hover:bg-gray-50 transition"
                                     wire:click="viewLog({{ $log->id }})">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xs text-gray-500">
                                            {{ $log->created_at->format('d M Y H:i') }}
                                        </span>
                                        <span class="text-xs px-1.5 py-0.5 rounded font-medium
                                            @if($log->status === 'completed') bg-green-100 text-green-700
                                            @elseif($log->status === 'failed') bg-red-100 text-red-700
                                            @else bg-yellow-100 text-yellow-700 @endif">
                                            {{ $log->status === 'completed' ? '✅ Sukses' : ($log->status === 'failed' ? '❌ Gagal' : '⏳ Berjalan') }}
                                        </span>
                                    </div>
                                    <div class="flex gap-2 text-xs">
                                        <span class="text-gray-600">{{ $log->target->name }}</span>
                                        @if($log->total_alerts > 0)
                                            <span class="text-gray-400">|</span>
                                            @if($log->high_count > 0) <span class="text-red-600">{{ $log->high_count }}H</span> @endif
                                            @if($log->medium_count > 0) <span class="text-yellow-600">{{ $log->medium_count }}M</span> @endif
                                            @if($log->low_count > 0) <span class="text-blue-600">{{ $log->low_count }}L</span> @endif
                                        @endif
                                    </div>
                                    @if($log->error_message)
                                        <p class="text-xs text-red-500 mt-1">⚠️ {{ $log->error_message }}</p>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Card Telegram dengan Radio Button --}}
                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-lg font-semibold mb-4">🤖 Notifikasi Telegram</h3>
                        
                        <div class="flex items-center gap-4 mb-4 p-3 bg-gray-50 rounded-lg">
                            <span class="text-sm font-medium text-gray-700 w-28">Kirim Notifikasi</span>

                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="telegramStatus" value="1"
                                       wire:click="toggleTelegram"
                                       {{ $telegramEnabled ? 'checked' : '' }}
                                       class="w-4 h-4 text-green-600 border-gray-300 focus:ring-green-500">
                                <span class="text-sm {{ $telegramEnabled ? 'font-medium text-green-700' : 'text-gray-800' }}">
                                    ✅ Aktif
                                </span>
                            </label>

                            <label class="flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="telegramStatus" value="0"
                                       wire:click="toggleTelegram"
                                       {{ !$telegramEnabled ? 'checked' : '' }}
                                       class="w-4 h-4 text-red-600 border-gray-300 focus:ring-red-500">
                                <span class="text-sm {{ !$telegramEnabled ? 'font-medium text-red-700' : 'text-gray-800' }}">
                                    ⏸️ Nonaktif
                                </span>
                            </label>
                        </div>
                        
                        @if($telegramEnabled)
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Bot Token</label>
                                <input type="password" wire:model="telegramBotToken" 
                                       placeholder="1234567890:ABCdefGHIjklMNOpqrsTUVwxyz"
                                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Chat ID</label>
                                <input type="text" wire:model="telegramChatId" 
                                       placeholder="-1234567890 atau 1234567890"
                                       class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <p class="text-xs text-gray-400">
                                💡 Biarkan kosong jika belum punya bot Telegram
                            </p>
                        </div>
                        @else
                            <p class="text-sm text-gray-500 mt-2">Notifikasi Telegram dinonaktifkan</p>
                            <p class="text-xs text-gray-400 mt-1">Aktifkan untuk menerima laporan harian via Telegram</p>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Modal Detail Log --}}
    @if($selectedLog)
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg p-6 max-w-lg w-full">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">📋 Detail Auto Scan</h3>
                <button wire:click="closeLog" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
            </div>

            <div class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">Website:</span>
                    <span class="font-medium">{{ $selectedLog->target->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">URL:</span>
                    <span class="text-blue-600 text-xs">{{ $selectedLog->target->url }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Waktu:</span>
                    <span>{{ $selectedLog->created_at->format('d M Y H:i:s') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Status:</span>
                    <span class="font-medium
                        @if($selectedLog->status === 'completed') text-green-600
                        @elseif($selectedLog->status === 'failed') text-red-600
                        @else text-yellow-600 @endif">
                        {{ $selectedLog->status === 'completed' ? '✅ Sukses' : ($selectedLog->status === 'failed' ? '❌ Gagal' : '⏳ Berjalan') }}
                    </span>
                </div>
                
                @if($selectedLog->status === 'completed')
                <div class="border-t pt-3">
                    <p class="font-medium mb-2">Temuan:</p>
                    <div class="flex gap-2">
                        @if($selectedLog->high_count > 0)
                            <span class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs font-medium">{{ $selectedLog->high_count }} High</span>
                        @endif
                        @if($selectedLog->medium_count > 0)
                            <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded text-xs font-medium">{{ $selectedLog->medium_count }} Medium</span>
                        @endif
                        @if($selectedLog->low_count > 0)
                            <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded text-xs font-medium">{{ $selectedLog->low_count }} Low</span>
                        @endif
                        @if($selectedLog->total_alerts === 0)
                            <span class="text-gray-500 text-xs">Tidak ada temuan</span>
                        @endif
                    </div>
                </div>
                @endif

                @if($selectedLog->error_message)
                <div class="border-t pt-3">
                    <p class="font-medium text-red-600">Error:</p>
                    <p class="text-xs text-red-500 mt-1">{{ $selectedLog->error_message }}</p>
                </div>
                @endif
            </div>

            <button wire:click="closeLog" 
                    class="mt-4 w-full bg-gray-200 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-300 transition">
                Tutup
            </button>
        </div>
    </div>
    @endif
</div>