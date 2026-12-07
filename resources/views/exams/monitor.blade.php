<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Monitor — {{ $exam->title }}
            </h2>
            <a href="{{ route('exams.show', $exam) }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">← Kembali ke Ujian</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Attempt</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Sedang Mengerjakan</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $summary['started'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Sudah Dikumpulkan</p>
                    <p class="text-2xl font-bold text-amber-600">{{ $summary['submitted'] }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Sudah Dinilai</p>
                    <p class="text-2xl font-bold text-green-600">{{ $summary['graded'] }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Siswa</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Mulai</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Kumpul</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Nilai</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($attempts as $attempt)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $attempt->user->name }} <span class="text-xs text-gray-500">({{ $attempt->user->email }})</span></td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $attempt->started_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $attempt->submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded
                                        {{ $attempt->status === 'started' ? 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200' : '' }}
                                        {{ $attempt->status === 'submitted' ? 'bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200' : '' }}
                                        {{ $attempt->status === 'graded' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : '' }}
                                        {{ $attempt->status === 'locked' ? 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200' : '' }}">
                                        {{ ucfirst($attempt->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                    {{ $attempt->score !== null ? number_format($attempt->score, 2) . ' / ' . number_format($attempt->max_score ?? 0, 2) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300 text-xs">{{ $attempt->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada attempt pada ujian ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $attempts->links() }}
        </div>
    </div>
</x-app-layout>
