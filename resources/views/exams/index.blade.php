<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Ujian
            </h2>
            <a href="{{ route('exams.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">+ Buat Ujian</a>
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

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Judul</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Mapel</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Durasi</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Jadwal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Soal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Peserta</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($exams as $exam)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $exam->title }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->subject }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->duration_minutes }} mnt</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 text-xs">
                                    {{ $exam->starts_at?->format('d M Y H:i') ?? '—' }}<br>
                                    s.d. {{ $exam->ends_at?->format('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->exam_questions_count }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->attempts_count }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded
                                        {{ $exam->status === 'published' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : '' }}
                                        {{ $exam->status === 'draft' ? 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200' : '' }}
                                        {{ $exam->status === 'closed' ? 'bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200' : '' }}
                                        {{ $exam->status === 'locked' ? 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200' : '' }}">
                                        {{ ucfirst($exam->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('exams.show', $exam) }}" class="text-indigo-600 hover:underline">Susun</a>
                                    <span class="text-gray-300 mx-1">|</span>
                                    <a href="{{ route('exams.monitor', $exam) }}" class="text-gray-600 dark:text-gray-300 hover:underline">Monitor</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Belum ada ujian. Klik "Buat Ujian" untuk menyusun ujian pertama.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $exams->links() }}
        </div>
    </div>
</x-app-layout>
