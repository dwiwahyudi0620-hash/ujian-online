<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Hasil Ujian — {{ $attempt->exam->title }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">{{ session('success') }}</div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-center">
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $attempt->exam->subject }} · {{ $attempt->exam->duration_minutes }} menit</p>
                <p class="mt-2 text-4xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $attempt->score !== null ? number_format($attempt->score, 2) : '—' }}
                    <span class="text-xl text-gray-500">/ {{ number_format($attempt->max_score ?? 0, 2) }}</span>
                </p>
                @if (($attempt->max_score ?? 0) > 0 && $attempt->score !== null)
                    <p class="mt-1 text-lg text-gray-700 dark:text-gray-300">{{ number_format($attempt->score / $attempt->max_score * 100, 1) }}%</p>
                @endif
                <p class="mt-2 text-sm">
                    <span class="px-2 py-1 text-xs rounded
                        {{ $attempt->status === 'graded' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : '' }}
                        {{ $attempt->status === 'submitted' ? 'bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200' : '' }}">
                        {{ $attempt->status === 'graded' ? 'Sudah dinilai' : 'Menunggu penilaian esai' }}
                    </span>
                </p>
                @if ($pendingEssays > 0)
                    <p class="mt-2 text-sm text-amber-700 dark:text-amber-300">{{ $pendingEssays }} jawaban esai masih menunggu dinilai guru.</p>
                @endif
                <p class="mt-2 text-xs text-gray-500">
                    Mulai {{ $attempt->started_at?->format('d M Y H:i') }} · Dikumpulkan {{ $attempt->submitted_at?->format('d M Y H:i') }}
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Nilai per soal</h3>
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">#</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Soal</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Jenis</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($attempt->questionAttempts as $i => $row)
                            <tr>
                                <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $i + 1 }}</td>
                                <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ Str::limit($row->question->content ?? '(soal dihapus)', 80) }}</td>
                                <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $row->question?->typeLabel() ?? '—' }}</td>
                                <td class="px-3 py-2 text-gray-700 dark:text-gray-300">
                                    {{ $row->score !== null ? number_format($row->score, 2) . ' / ' . number_format($row->max_score, 2) : 'Menunggu dinilai' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <a href="{{ route('take.index') }}" class="text-sm text-gray-600 dark:text-gray-300 hover:underline">← Kembali ke Daftar Ujian</a>
        </div>
    </div>
</x-app-layout>
