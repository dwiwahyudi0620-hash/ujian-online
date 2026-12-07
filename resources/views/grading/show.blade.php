<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Nilai Esai — {{ $queue->attempt->user->name ?? '—' }}
            </h2>
            <a href="{{ route('grading.index') }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">← Antrean</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                    @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $queue->attempt->exam->title ?? '—' }} · Dikumpulkan {{ $queue->attempt->submitted_at?->format('d M Y H:i') ?? '—' }}</p>
                <p class="mt-2 text-base font-medium text-gray-900 dark:text-gray-100 whitespace-pre-line">{{ $question->content }}</p>

                <div class="mt-4 border border-gray-200 dark:border-gray-700 rounded-lg p-4 bg-gray-50 dark:bg-gray-900/50">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-2">Jawaban siswa</p>
                    <p class="text-gray-900 dark:text-gray-100 whitespace-pre-line">{{ $answer !== null && $answer !== '' ? $answer : '(tidak dijawab)' }}</p>
                </div>

                @if ($queue->essayGrade)
                    <div class="mt-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">
                        Sudah dinilai oleh {{ $queue->essayGrade->grader?->name ?? '—' }}:
                        <strong>{{ number_format($queue->essayGrade->score, 2) }} / {{ number_format($queue->essayGrade->max_score, 2) }}</strong>
                        @if ($queue->essayGrade->comment)
                            <br>Komentar: {{ $queue->essayGrade->comment }}
                        @endif
                    </div>
                @endif
            </div>

            @if ($queue->status === 'pending')
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Penilaian</h3>
                    <form method="POST" action="{{ route('grading.store', $queue) }}" class="space-y-4">
                        @csrf

                        @if ($rubric)
                            <p class="text-sm text-gray-600 dark:text-gray-300">Rubrik: <strong>{{ $rubric->title }}</strong></p>
                            @foreach ($rubric->criteria as $criterion)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                        {{ $criterion->title }} (maks {{ number_format($criterion->max_score, 2) }})
                                    </label>
                                    @if ($criterion->description)
                                        <p class="text-xs text-gray-500">{{ $criterion->description }}</p>
                                    @endif
                                    <input type="number" step="0.5" min="0" max="{{ $criterion->max_score }}"
                                           name="criteria[{{ $criterion->id }}]" value="{{ old('criteria.' . $criterion->id, 0) }}" required
                                           class="mt-1 w-32 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                                </div>
                            @endforeach
                            <p class="text-xs text-gray-500">Skor total = jumlah skor kriteria (dibatasi skor maks soal).</p>
                        @else
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Skor langsung (tanpa rubrik)</label>
                                <input type="number" step="0.5" min="0" name="score" value="{{ old('score', 0) }}" required
                                       class="mt-1 w-32 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Komentar (opsional)</label>
                            <textarea name="comment" rows="3" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">{{ old('comment') }}</textarea>
                        </div>

                        <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Simpan Nilai</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
