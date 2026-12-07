<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Ujian Saya
        </h2>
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

            <div class="grid gap-4 md:grid-cols-2">
                @forelse ($exams as $exam)
                    @php
                        $myAttempts = $attempts->get($exam->id, collect());
                        $active = $myAttempts->firstWhere('status', 'started');
                        $finished = $myAttempts->whereIn('status', ['submitted', 'graded']);
                        $open = $exam->isOpenForStudents();
                    @endphp
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                        <h3 class="font-semibold text-lg text-gray-900 dark:text-gray-100">{{ $exam->title }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                            {{ $exam->subject }} · {{ $exam->duration_minutes }} menit · {{ $exam->exam_questions_count }} soal
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            {{ $exam->starts_at?->format('d M Y H:i') ?? 'Tanpa jadwal mulai' }}
                            s.d. {{ $exam->ends_at?->format('d M Y H:i') ?? 'tanpa batas akhir' }}
                        </p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($active)
                                <a href="{{ route('take.show', $active) }}" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">Lanjutkan Ujian →</a>
                            @elseif ($finished->isNotEmpty() && $finished->count() >= $exam->maxAttempts())
                                <a href="{{ route('take.result', $finished->first()) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Lihat Hasil</a>
                            @elseif ($open)
                                <form method="POST" action="{{ route('take.start', $exam) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700">Mulai Ujian</button>
                                </form>
                                <a href="{{ route('take.offline', $exam) }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">Mode Offline</a>
                            @else
                                <span class="text-sm text-gray-500">Ujian belum dibuka atau sudah ditutup.</span>
                            @endif
                        </div>

                        @if ($finished->isNotEmpty())
                            <p class="mt-3 text-xs text-gray-500">
                                Percobaan dipakai: {{ $finished->count() }}/{{ $exam->maxAttempts() }} ·
                                Nilai terakhir: {{ $finished->first()->score !== null ? number_format($finished->first()->score, 2) . ' / ' . number_format($finished->first()->max_score ?? 0, 2) : 'menunggu penilaian esai' }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-gray-500 col-span-2">Belum ada ujian yang diterbitkan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <script src="{{ asset('js/device.js') }}"></script>
</x-app-layout>
