<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Perangkat Siswa
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">{{ session('success') }}</div>
            @endif

            @if ($pendingSwitches->isNotEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Pengajuan pergantian perangkat ({{ $pendingSwitches->count() }})</h3>
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Siswa</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Perangkat Baru</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Alasan</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Diajukan</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($pendingSwitches as $binding)
                                <tr>
                                    <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ $binding->user->name }} <span class="text-xs text-gray-500">({{ $binding->user->email }})</span></td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $binding->device->device_name ?? $binding->device->device_id }} <span class="text-xs text-gray-500">({{ Str::limit($binding->device->device_id, 12) }})</span></td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $binding->reason }}</td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $binding->created_at->format('d M Y H:i') }}</td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('devices.approve', $binding) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-green-600 text-xs font-semibold hover:underline">Setujui</button>
                                        </form>
                                        <span class="text-gray-300 mx-1">|</span>
                                        <form method="POST" action="{{ route('devices.reject', $binding) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-red-600 text-xs hover:underline">Tolak</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Pemilik</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Perangkat</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Terikat?</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Terakhir Terlihat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($devices as $device)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $device->user->name }} <span class="text-xs text-gray-500">({{ $device->user->email }})</span></td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $device->device_name ?? '—' }} <span class="text-xs text-gray-500">({{ Str::limit($device->device_id, 16) }})</span></td>
                                <td class="px-4 py-3">
                                    @if ($device->activeBinding)
                                        <span class="px-2 py-1 text-xs rounded bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200">Terikat</span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">Tidak terikat</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ ucfirst($device->status) }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $device->last_seen_at?->format('d M Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada perangkat terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $devices->links() }}

            <p class="text-xs text-gray-500">Catatan: di web, device binding bersifat peringatan + log. Attempt dari perangkat tak terikat tetap bisa dimulai tetapi dicatat dan ditampilkan sebagai peringatan ke proktor. Pemblokiran keras berlaku di aplikasi Flutter (minggu 10–11).</p>
        </div>
    </div>
</x-app-layout>
