<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Monitor Ujian
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Ujian</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Mapel</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Soal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Attempt</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($exams as $exam)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $exam->title }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->subject }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->exam_questions_count }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $exam->attempts_count }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ ucfirst($exam->status) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('exams.monitor', $exam) }}" class="text-indigo-600 hover:underline">Monitor →</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada ujian yang diterbitkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $exams->links() }}
        </div>
    </div>
</x-app-layout>
