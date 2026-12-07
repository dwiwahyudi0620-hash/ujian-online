<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Pusat Kendali Ujian
            </h2>
            <div class="flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                <span>Diperbarui <span id="cc-generated-at">{{ $data['generated_at'] }}</span> · otomatis tiap 20 detik</span>
                <button type="button" id="cc-refresh" class="px-3 py-1 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-semibold text-gray-700 dark:text-gray-200">Muat Ulang</button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                    @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            {{-- Peringatan aktif --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Peringatan Aktif</h3>
                <div id="alerts-list" class="space-y-2">
                    @forelse ($data['alerts'] as $alert)
                        <div class="flex flex-wrap items-start gap-3 px-3 py-2 rounded-md border text-sm
                            {{ $alert['level'] === 'kritis' ? 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800 text-red-800 dark:text-red-200' : '' }}
                            {{ $alert['level'] === 'waspada' ? 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200' : '' }}
                            {{ $alert['level'] === 'info' ? 'bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200' : '' }}">
                            <span class="font-bold uppercase text-xs mt-0.5">{{ $alert['level'] }}</span>
                            <span class="px-2 py-0.5 text-xs bg-gray-200 dark:bg-gray-700 rounded">{{ $alert['type'] }}</span>
                            <div class="flex-1 min-w-[200px]">
                                <p class="font-semibold">{{ $alert['title'] }}</p>
                                @if ($alert['detail'])<p class="text-xs opacity-80">{{ $alert['detail'] }}</p>@endif
                                <p class="text-xs opacity-60 mt-1">{{ $alert['created_at'] }}</p>
                            </div>
                            @if ($alert['related_type'] === 'attempt' && $alert['related_id'])
                                <a href="{{ route('command-center.student', $alert['related_id']) }}" class="underline text-xs font-semibold">Lihat siswa</a>
                            @endif
                            <form method="POST" action="{{ route('command-center.resolve-alert', $alert['id']) }}">
                                @csrf
                                <button type="submit" class="underline text-xs font-semibold">Tandai selesai</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Tidak ada peringatan aktif.</p>
                    @endforelse
                </div>
                <p class="mt-3 text-xs text-gray-500">Peringatan anomali adalah indikasi untuk proktor, bukan vonis otomatis. Nilai siswa tidak diubah oleh sistem peringatan.</p>
            </div>

            @if (in_array('ringkasan', $data['panels'], true) && isset($data['summary']))
                {{-- Ringkasan Kepsek: angka saja --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Ringkasan Pelaksanaan Ujian</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="sum-sessions">{{ $data['summary']['sessions_active'] }}</p><p class="text-xs text-gray-500">Sesi aktif</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="sum-present">{{ $data['summary']['present'] }} / {{ $data['summary']['participants'] }}</p><p class="text-xs text-gray-500">Hadir / peserta</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="sum-submitted">{{ $data['summary']['submitted'] }} / {{ $data['summary']['attempts'] }}</p><p class="text-xs text-gray-500">Selesai / attempt</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="sum-alerts">{{ $data['summary']['alerts_active'] }} ({{ $data['summary']['alerts_critical'] }} kritis)</p><p class="text-xs text-gray-500">Peringatan aktif</p></div>
                    </div>
                </div>
            @endif

            @if (in_array('ujian', $data['panels'], true) && isset($data['exam']))
                {{-- Panel ujian --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-1">Panel Ujian — <span id="exam-sessions">{{ $data['exam']['sessions_active'] }}</span> sesi aktif</h3>
                    <p class="text-xs text-gray-500 mb-4">Sinkron offline: <span id="offline-packages">{{ $data['exam']['offline']['downloaded'] }}</span> / {{ $data['exam']['offline']['packages'] }} paket terunduh · <span id="offline-pending">{{ $data['exam']['offline']['pending_answers'] }}</span> jawaban offline belum terkirim.</p>
                    @forelse ($data['exam']['rooms'] as $room)
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 mb-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="font-semibold text-gray-900 dark:text-gray-100">{{ $room['room_name'] }} — {{ $room['exam_title'] }}</h4>
                                <span class="text-xs text-gray-500">{{ $room['session_name'] }}</span>
                            </div>
                            <div class="grid grid-cols-3 md:grid-cols-6 gap-2 mt-3 text-center text-sm">
                                <div class="bg-gray-50 dark:bg-gray-700 rounded p-2"><p class="font-bold" id="room-{{ $room['session_id'] }}-participants">{{ $room['participants'] }}</p><p class="text-xs text-gray-500">Peserta</p></div>
                                <div class="bg-gray-50 dark:bg-gray-700 rounded p-2"><p class="font-bold" id="room-{{ $room['session_id'] }}-present">{{ $room['present'] }}</p><p class="text-xs text-gray-500">Hadir</p></div>
                                <div class="bg-gray-50 dark:bg-gray-700 rounded p-2"><p class="font-bold" id="room-{{ $room['session_id'] }}-started">{{ $room['started'] }}</p><p class="text-xs text-gray-500">Sedang ujian</p></div>
                                <div class="bg-gray-50 dark:bg-gray-700 rounded p-2"><p class="font-bold" id="room-{{ $room['session_id'] }}-submitted">{{ $room['submitted'] }}</p><p class="text-xs text-gray-500">Selesai</p></div>
                                <div class="bg-gray-50 dark:bg-gray-700 rounded p-2"><p class="font-bold" id="room-{{ $room['session_id'] }}-locked">{{ $room['locked'] }}</p><p class="text-xs text-gray-500">Dikunci</p></div>
                                <div class="bg-gray-50 dark:bg-gray-700 rounded p-2"><p class="font-bold" id="room-{{ $room['session_id'] }}-notstarted">{{ $room['not_started'] }}</p><p class="text-xs text-gray-500">Belum mulai</p></div>
                            </div>
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm mt-3">
                                <thead><tr>
                                    <th class="px-2 py-2 text-left font-medium text-gray-500">Siswa</th>
                                    <th class="px-2 py-2 text-left font-medium text-gray-500">Hadir</th>
                                    <th class="px-2 py-2 text-left font-medium text-gray-500">Status</th>
                                    <th class="px-2 py-2 text-left font-medium text-gray-500">Nilai</th>
                                    <th class="px-2 py-2"></th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($room['students'] as $s)
                                        <tr>
                                            <td class="px-2 py-2 text-gray-900 dark:text-gray-100">{{ $s['name'] }} @if ($s['anomaly'])<span class="ml-1 px-1.5 py-0.5 text-xs bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200 rounded">anomali</span>@endif</td>
                                            <td class="px-2 py-2 text-gray-700 dark:text-gray-300">{{ $s['attendance'] === 'hadir' ? 'Hadir' : 'Belum' }}</td>
                                            <td class="px-2 py-2 text-gray-700 dark:text-gray-300">{{ $s['status'] }}</td>
                                            <td class="px-2 py-2 text-gray-700 dark:text-gray-300">{{ $s['score'] !== null ? number_format((float) $s['score'], 2).' / '.number_format((float) $s['max_score'], 2) : '—' }}</td>
                                            <td class="px-2 py-2 text-right">@if ($s['attempt_id'])<a href="{{ route('command-center.student', $s['attempt_id']) }}" class="text-indigo-600 hover:underline text-xs font-semibold">Detail</a>@endif</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada sesi aktif. Buat sesi di menu Sesi &amp; Ruangan, lalu ubah statusnya menjadi "active".</p>
                    @endforelse
                </div>
            @endif

            @if (in_array('server', $data['panels'], true) && isset($data['server']))
                {{-- Panel server --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-1">Panel Server</h3>
                    <p class="text-xs text-gray-500 mb-4">Cuplikan terakhir <span id="srv-recorded">{{ $data['server']['recorded_at'] }}</span> ·
                        Monitor-server :8090: <span id="srv-monitor">{{ $data['server']['monitor_available'] ? 'tersedia' : 'TIDAK tersedia — metrik dasar tidak dapat dibaca' }}</span></p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-cpu">{{ $data['server']['cpu_total'] !== null ? number_format((float) $data['server']['cpu_total'], 1).'%' : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">CPU total</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-mem">{{ $data['server']['mem_percent'] !== null ? number_format((float) $data['server']['mem_percent'], 1).'%' : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">RAM terpakai</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-disk">{{ $data['server']['disk_free_percent'] !== null ? number_format((float) $data['server']['disk_free_percent'], 1).'%' : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">Disk tersisa</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-load">{{ $data['server']['load_1'] !== null ? number_format((float) $data['server']['load_1'], 2) : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">Load 1 mnt</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-req">{{ $data['server']['request_rate'] !== null ? number_format((float) $data['server']['request_rate'], 2).'/dtk' : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">Laju request</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-err">{{ $data['server']['error_5xx_rate'] !== null ? number_format((float) $data['server']['error_5xx_rate'], 2).'%' : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">Error 5xx</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-p95">{{ $data['server']['p95_ms'] !== null ? $data['server']['p95_ms'].' ms' : 'tidak tersedia' }}</p><p class="text-xs text-gray-500">Respons p95</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="srv-redis">{{ $data['server']['redis_connected'] === null ? 'tidak tersedia' : ($data['server']['redis_connected'] ? 'Terhubung' : 'PUTUS') }}</p><p class="text-xs text-gray-500">Redis</p></div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">Worker PHP-FPM: {{ $data['server']['php_fpm_active'] !== null ? $data['server']['php_fpm_active'].' aktif' : 'tidak tersedia (aplikasi berjalan lewat artisan serve, bukan PHP-FPM)' }} · Suhu maks: {{ $data['server']['temp_max'] !== null ? $data['server']['temp_max'].'°C' : 'tidak tersedia' }} · Uptime: {{ $data['server']['uptime_seconds'] !== null ? gmdate('H:i:s', (int) $data['server']['uptime_seconds']) : 'tidak tersedia' }}</p>
                    @if ($data['server']['history'])
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-xs mt-4">
                            <thead><tr><th class="px-2 py-1 text-left font-medium text-gray-500">Waktu</th><th class="px-2 py-1 text-left font-medium text-gray-500">CPU</th><th class="px-2 py-1 text-left font-medium text-gray-500">RAM</th><th class="px-2 py-1 text-left font-medium text-gray-500">Req/dtk</th><th class="px-2 py-1 text-left font-medium text-gray-500">5xx</th></tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700" id="srv-history">
                                @foreach (array_slice($data['server']['history'], -10) as $h)
                                    <tr><td class="px-2 py-1">{{ $h['at'] }}</td><td class="px-2 py-1">{{ $h['cpu'] !== null ? number_format((float) $h['cpu'], 1).'%' : '—' }}</td><td class="px-2 py-1">{{ $h['mem'] !== null ? number_format((float) $h['mem'], 1).'%' : '—' }}</td><td class="px-2 py-1">{{ $h['req'] !== null ? number_format((float) $h['req'], 2) : '—' }}</td><td class="px-2 py-1">{{ $h['err'] !== null ? number_format((float) $h['err'], 2).'%' : '—' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endif

            @if (in_array('perangkat', $data['panels'], true) && isset($data['devices']))
                {{-- Panel perangkat --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-1">Panel Perangkat</h3>
                    <p class="text-xs text-gray-500 mb-4">Yang dipantau hanya status terkait ujian (baterai, jaringan, versi aplikasi, status aplikasi) — <strong>BUKAN isi HP siswa</strong> (foto, pesan, aplikasi lain).</p>
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-center">
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="dev-total">{{ $data['devices']['total'] }}</p><p class="text-xs text-gray-500">Perangkat</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="dev-online">{{ $data['devices']['online'] }}</p><p class="text-xs text-gray-500">Online</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="dev-offline">{{ $data['devices']['offline_long'] }}</p><p class="text-xs text-gray-500">Offline &gt; 5 mnt</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="dev-battery">{{ $data['devices']['low_battery'] }}</p><p class="text-xs text-gray-500">Baterai &lt; 15%</p></div>
                        <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg"><p class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="dev-rooted">{{ $data['devices']['rooted'] }}</p><p class="text-xs text-gray-500">Ter-root</p></div>
                    </div>
                    @if ($data['devices']['problems'])
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm mt-4">
                            <thead><tr><th class="px-2 py-2 text-left font-medium text-gray-500">Siswa / Perangkat</th><th class="px-2 py-2 text-left font-medium text-gray-500">Status</th><th class="px-2 py-2 text-left font-medium text-gray-500">Baterai</th><th class="px-2 py-2 text-left font-medium text-gray-500">Jaringan</th><th class="px-2 py-2 text-left font-medium text-gray-500">Aplikasi</th><th class="px-2 py-2 text-left font-medium text-gray-500">Pindah apl.</th><th class="px-2 py-2 text-left font-medium text-gray-500">Terakhir terlihat</th></tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($data['devices']['problems'] as $d)
                                    <tr>
                                        <td class="px-2 py-2 text-gray-900 dark:text-gray-100">{{ $d['user'] }}<br><span class="text-xs text-gray-500">{{ $d['device_name'] }}</span></td>
                                        <td class="px-2 py-2">{{ $d['online'] ? 'Online' : 'Offline' }} · {{ $d['status'] }}@if ($d['is_rooted']) · <span class="text-red-600 font-semibold">ROOT</span>@endif</td>
                                        <td class="px-2 py-2">{{ $d['battery'] !== null ? $d['battery'].'%' : '—' }}</td>
                                        <td class="px-2 py-2">{{ $d['network'] ?? '—' }}</td>
                                        <td class="px-2 py-2">{{ $d['app_version'] ?? '—' }} ({{ $d['app_state'] ?? '—' }})</td>
                                        <td class="px-2 py-2">{{ $d['switch_count'] }}x</td>
                                        <td class="px-2 py-2">{{ $d['last_seen'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-sm text-gray-500 mt-4">Tidak ada perangkat bermasalah saat ini.</p>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <script>
        window.COMMAND_CENTER = {
            dataUrl: @json(route('command-center.data')),
            csrf: @json(csrf_token()),
        };
    </script>
    <script src="{{ asset('js/command-center.js') }}"></script>
</x-app-layout>
