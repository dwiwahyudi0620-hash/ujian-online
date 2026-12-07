<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Penilaian Esai
            </h2>
            <div class="flex gap-2 items-center">
                <span class="text-sm text-gray-600 dark:text-gray-300">{{ $pendingCount }} menunggu dinilai</span>
                @if ($pendingRegrade > 0)
                    <form method="POST" action="{{ route('grading.regrade') }}" class="inline" onsubmit="return confirm('Jalankan re-grade untuk {{ $pendingRegrade }} revisi soal yang menunggu? Nilai attempt yang terdampak akan dihitung ulang.');">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-3 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700">Re-grade ({{ $pendingRegrade }})</button>
                    </form>
                @endif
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

            <div class="flex gap-2">
                <a href="{{ route('grading.index', ['status' => 'pending']) }}" class="px-3 py-1 text-sm rounded {{ $status === 'pending' ? 'bg-gray-800 text-white dark:bg-gray-200 dark:text-gray-800' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-300 dark:border-gray-600' }}">Menunggu</a>
                <a href="{{ route('grading.index', ['status' => 'graded']) }}" class="px-3 py-1 text-sm rounded {{ $status === 'graded' ? 'bg-gray-800 text-white dark:bg-gray-200 dark:text-gray-800' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-300 dark:border-gray-600' }}">Sudah Dinilai</a>
                <a href="{{ route('grading.index', ['status' => 'semua']) }}" class="px-3 py-1 text-sm rounded {{ $status === 'semua' ? 'bg-gray-800 text-white dark:bg-gray-200 dark:text-gray-800' : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-300 dark:border-gray-600' }}">Semua</a>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Siswa</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Ujian</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Soal Esai</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Masuk</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($queue as $item)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $item->attempt->user->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $item->attempt->exam->title ?? '—' }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ Str::limit($item->question->content ?? '(soal dihapus)', 70) }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $item->created_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded {{ $item->status === 'pending' ? 'bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200' : 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' }}">
                                        {{ $item->status === 'pending' ? 'Menunggu' : 'Dinilai' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('grading.show', $item) }}" class="text-indigo-600 hover:underline">{{ $item->status === 'pending' ? 'Nilai' : 'Lihat' }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada esai pada antrean ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $queue->links() }}
        </div>
    </div>
</x-app-layout>
