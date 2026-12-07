<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Detail Siswa — {{ $detail['user'] }}
            </h2>
            <a href="{{ route('command-center.index') }}" class="text-sm text-indigo-600 hover:underline">← Kembali ke Pusat Kendali</a>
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

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div><p class="text-gray-500 text-xs">Ujian</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['exam'] }}</p></div>
                    <div><p class="text-gray-500 text-xs">Status</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['status'] }}</p></div>
                    <div><p class="text-gray-500 text-xs">Mulai</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['started_at'] ?? '—' }}</p></div>
                    <div><p class="text-gray-500 text-xs">Selesai</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['submitted_at'] ?? '—' }}</p></div>
                    <div><p class="text-gray-500 text-xs">Soal dijawab</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['answered'] }} / {{ $detail['total_questions'] }}</p></div>
                    <div><p class="text-gray-500 text-xs">Soal terakhir dijawab</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['last_answered_at'] ?? '—' }}</p></div>
                    <div><p class="text-gray-500 text-xs">Pindah aplikasi</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['switch_count'] }}x</p></div>
                    <div><p class="text-gray-500 text-xs">Nilai</p><p class="font-semibold text-gray-900 dark:text-gray-100">{{ $detail['score'] !== null ? number_format((float) $detail['score'], 2).' / '.number_format((float) $detail['max_score'], 2) : '—' }}</p></div>
                </div>
                @if ($detail['last_answered_question'])
                    <p class="mt-3 text-xs text-gray-500">Soal terakhir: {{ $detail['last_answered_question'] }}</p>
                @endif
                @if ($detail['status'] === 'locked')
                    <div class="mt-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                        Attempt dikunci {{ $detail['locked_at'] ? 'pada '.$detail['locked_at'] : '' }} oleh {{ $detail['locked_by'] ?? 'proktor' }}. Alasan: {{ $detail['lock_reason'] ?? '—' }}
                    </div>
                @endif
            </div>

            @if ($detail['alerts'])
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Peringatan Anomali (indikasi, bukan vonis)</h3>
                    @foreach ($detail['alerts'] as $a)
                        <div class="px-3 py-2 rounded-md border text-sm mb-2 {{ $a['level'] === 'kritis' ? 'bg-red-50 dark:bg-red-900/20 border-red-200 text-red-800' : 'bg-amber-50 dark:bg-amber-900/20 border-amber-200 text-amber-800' }}">
                            <p class="font-semibold">{{ $a['title'] }}</p>
                            @if ($a['detail'])<p class="text-xs opacity-80">{{ $a['detail'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Riwayat Peristiwa</h3>
                    @forelse ($detail['events'] as $e)
                        <p class="text-sm text-gray-700 dark:text-gray-300 py-1 border-b border-gray-100 dark:border-gray-700 last:border-0"><span class="font-mono text-xs">{{ $e['at'] }}</span> · <strong>{{ $e['type'] }}</strong>@if ($e['detail']) — {{ $e['detail'] }}@endif</p>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada peristiwa tercatat.</p>
                    @endforelse
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Pesan Proktor Terkirim</h3>
                    @forelse ($detail['messages'] as $m)
                        <p class="text-sm text-gray-700 dark:text-gray-300 py-1 border-b border-gray-100 dark:border-gray-700 last:border-0"><span class="font-mono text-xs">{{ $m['at'] }}</span> · {{ $m['from'] }}: {{ $m['message'] }} <span class="text-xs text-gray-400">({{ $m['read'] ? 'dibaca' : 'belum dibaca' }})</span></p>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada pesan.</p>
                    @endforelse
                </div>
            </div>

            @if (in_array(Auth::user()->role, ['super_admin', 'admin', 'guru', 'pengawas'], true))
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-4">Tindakan Proktor</h3>
                    <div class="grid gap-6 md:grid-cols-3">
                        @if ($detail['status'] === 'started')
                            <form method="POST" action="{{ route('command-center.lock', $attempt) }}" class="space-y-2">
                                @csrf
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Alasan penguncian</label>
                                <input type="text" name="reason" required maxlength="500" placeholder="mis. pindah aplikasi berulang"
                                       class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                                <button type="submit" onclick="return confirm('Kunci attempt siswa ini? Siswa tidak dapat lanjut sampai dibuka.');"
                                        class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-semibold hover:bg-red-700">Kunci Attempt</button>
                            </form>
                        @elseif ($detail['status'] === 'locked')
                            <form method="POST" action="{{ route('command-center.unlock', $attempt) }}">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md text-sm font-semibold hover:bg-green-700">Buka Kunci Attempt</button>
                            </form>
                        @else
                            <p class="text-sm text-gray-500">Attempt sudah selesai — tidak ada tindakan kunci/buka.</p>
                        @endif
                        <form method="POST" action="{{ route('command-center.message', $attempt) }}" class="space-y-2">
                            @csrf
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kirim pesan ke perangkat siswa</label>
                            <input type="text" name="message" required maxlength="500" placeholder="mis. Kembali ke aplikasi ujian."
                                   class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-semibold hover:bg-indigo-700">Kirim Pesan</button>
                        </form>
                        <form method="POST" action="{{ route('command-center.note', $attempt) }}" class="space-y-2">
                            @csrf
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Catat kejadian</label>
                            <input type="text" name="note" required maxlength="1000" placeholder="mis. Siswa izin ke toilet 5 menit."
                                   class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                            <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 rounded-md text-sm font-semibold hover:bg-gray-700">Simpan Catatan</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
