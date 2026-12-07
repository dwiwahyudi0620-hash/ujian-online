<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $exam->title }}
            </h2>
            <div class="flex items-center gap-3">
                <span id="save-status" class="text-xs text-gray-500 dark:text-gray-400">Jawaban tersimpan otomatis.</span>
                <span class="px-3 py-1 rounded-md bg-gray-800 dark:bg-gray-200 text-white dark:text-gray-800 font-mono text-sm">
                    Sisa waktu: <span id="timer">--:--:--</span>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('device_warning') || ($deviceCheck['warning'] ?? null))
                <div class="mb-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 px-4 py-3 rounded-md text-sm">
                    {{ session('device_warning') ?? $deviceCheck['warning'] }}
                </div>
            @endif
            @if (session('info'))
                <div class="mb-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200 px-4 py-3 rounded-md text-sm">{{ session('info') }}</div>
            @endif

            @if (isset($messages) && $messages->isNotEmpty())
                <div class="mb-4 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 text-indigo-800 dark:text-indigo-200 px-4 py-3 rounded-md text-sm">
                    <strong>Pesan dari proktor:</strong>
                    @foreach ($messages as $m)
                        <p>{{ $m->sender?->name ?? 'Proktor' }}: {{ $m->message }}</p>
                    @endforeach
                </div>
            @endif
            <div id="proctor-banner" class="hidden mb-4 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 text-indigo-800 dark:text-indigo-200 px-4 py-3 rounded-md text-sm">
                <strong>Pesan dari proktor:</strong> <span id="proctor-text"></span>
            </div>

            <div id="offline-banner" class="hidden mb-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                Koneksi terputus — jawaban disimpan di perangkat ini dan akan dikirim otomatis saat koneksi kembali.
                <button type="button" id="sync-now" class="ml-2 underline font-semibold">Sinkronkan sekarang</button>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1fr_220px]">
                <form id="exam-form" method="POST" action="{{ route('take.submit', $attempt) }}">
                    @csrf
                    <div class="space-y-6">
                        @foreach ($rows as $i => $row)
                            @php $q = $row->question; @endphp
                            <div id="soal-{{ $i + 1 }}" class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                                <div class="flex flex-wrap gap-2 mb-2">
                                    <span class="text-sm font-bold text-gray-900 dark:text-gray-100">Soal {{ $i + 1 }}</span>
                                    <span class="px-2 py-0.5 text-xs bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200 rounded">{{ $q->typeLabel() }}</span>
                                    <span class="px-2 py-0.5 text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded">Bobot {{ number_format($row->max_score, 2) }}</span>
                                    <span class="answered-mark ml-auto text-xs font-semibold {{ $row->isAnswered() ? 'text-green-600' : 'text-gray-400' }}">
                                        {{ $row->isAnswered() ? '✓ Sudah dijawab' : 'Belum dijawab' }}
                                    </span>
                                </div>
                                <p class="text-base font-medium text-gray-900 dark:text-gray-100 whitespace-pre-line">{{ $q->content }}</p>
                                @include('partials.question-answer', [
                                    'question' => $q,
                                    'display' => $display[$q->id],
                                    'answer' => $row->answer,
                                    'number' => $i + 1,
                                    'disabled' => false,
                                ])
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <button type="submit" id="submit-btn" onclick="return confirm('Kumpulkan ujian ini? Jawaban tidak bisa diubah setelah dikumpulkan.');"
                                class="px-6 py-3 bg-green-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-green-700">
                            Kumpulkan Ujian
                        </button>
                        <button type="button" id="save-now-btn" class="px-4 py-3 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-sm text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">
                            Simpan Sekarang
                        </button>
                    </div>
                </form>

                {{-- Navigasi soal --}}
                <aside class="lg:sticky lg:top-4 h-fit">
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                        <h3 class="font-semibold text-sm text-gray-900 dark:text-gray-100 mb-3">Navigasi Soal</h3>
                        <div class="grid grid-cols-5 lg:grid-cols-4 gap-2">
                            @foreach ($rows as $i => $row)
                                <a href="#soal-{{ $i + 1 }}"
                                   class="nav-num flex items-center justify-center h-9 rounded border text-sm font-semibold
                                   {{ $row->isAnswered() ? 'bg-green-100 dark:bg-green-900 border-green-300 dark:border-green-700 text-green-800 dark:text-green-200' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300' }}"
                                   data-question-id="{{ $row->question_id }}">{{ $i + 1 }}</a>
                            @endforeach
                        </div>
                        <p class="mt-3 text-xs text-gray-500">Hijau = sudah dijawab. Jawaban tersimpan otomatis tiap ±25 detik.</p>
                        <p class="mt-2 text-xs text-gray-500">Bila koneksi putus, jawaban disimpan di perangkat dan dikirim saat online kembali.</p>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <script>
        window.UJIAN = {
            saveUrl: @json(route('take.save', $attempt)),
            submitUrl: @json(route('take.submit', $attempt)),
            eventUrl: @json(route('devices.event')),
            heartbeatUrl: @json(route('devices.heartbeat')),
            messagesUrl: @json(route('take.messages', $attempt)),
            remainingSeconds: {{ $remaining }},
            attemptId: {{ $attempt->id }},
            csrf: @json(csrf_token()),
        };
    </script>
    <script src="{{ asset('js/exam-take.js') }}"></script>
</x-app-layout>
