<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Perangkat Saya
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                    @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Satu akun terikat ke satu perangkat. Bila Anda ganti HP (rusak, hilang, atau baru), ajukan pergantian di bawah — Admin akan menyetujuinya.
                    @if ($activeBinding)
                        Perangkat terikat Anda saat ini: <strong>{{ $activeBinding->device->device_name ?? $activeBinding->device->device_id }}</strong>.
                    @else
                        Anda belum punya perangkat terikat — perangkat pertama yang Anda pakai untuk login akan terikat otomatis.
                    @endif
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Perangkat</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Terikat?</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Terakhir Terlihat</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($devices as $device)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $device->device_name ?? '—' }} <span class="text-xs text-gray-500">({{ Str::limit($device->device_id, 16) }})</span></td>
                                <td class="px-4 py-3">
                                    @if ($device->activeBinding)
                                        <span class="px-2 py-1 text-xs rounded bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200">Terikat</span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200">Tidak terikat</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $device->last_seen_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if (! $device->activeBinding)
                                        <form method="POST" action="{{ route('devices.switch', $device) }}" class="inline-flex items-center gap-2">
                                            @csrf
                                            <input type="text" name="reason" placeholder="Alasan ganti perangkat..." required class="w-48 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-xs">
                                            <button type="submit" class="text-indigo-600 text-xs font-semibold hover:underline">Ajukan Jadi Perangkat Terikat</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada perangkat terdaftar. Buka halaman ujian untuk mendaftarkan perangkat ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($mySwitches->isNotEmpty())
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Riwayat pengajuan pergantian</h3>
                    <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-2">
                        @foreach ($mySwitches as $sw)
                            <li>
                                {{ $sw->device->device_name ?? $sw->device->device_id }} —
                                <strong>{{ ucfirst($sw->status) }}</strong>
                                ({{ $sw->created_at->format('d M Y H:i') }}) — {{ $sw->reason }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
