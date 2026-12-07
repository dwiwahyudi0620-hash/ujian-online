<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Susun Ujian — {{ $exam->title }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('exams.monitor', $exam) }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">Monitor</a>
                <a href="{{ route('exams.edit', $exam) }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">Ubah</a>
                <a href="{{ route('exams.index') }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">← Daftar</a>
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

            {{-- Info ujian + aksi terbit/tutup --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 flex flex-wrap items-center gap-4">
                <div class="flex-1 min-w-[200px]">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        <strong>{{ $exam->subject }}</strong> ·
                        {{ $exam->duration_minutes }} menit ·
                        {{ $exam->examQuestions->count() }} soal ·
                        total bobot {{ number_format($exam->examQuestions->sum('weight'), 2) }}
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        {{ $exam->starts_at?->format('d M Y H:i') ?? 'Tanpa jadwal mulai' }}
                        s.d. {{ $exam->ends_at?->format('d M Y H:i') ?? 'tanpa batas akhir' }} ·
                        Batas percobaan: {{ $exam->maxAttempts() }}x ·
                        Soal diacak: {{ $exam->shuffleQuestions() ? 'ya' : 'tidak' }}
                    </p>
                </div>
                <span class="px-2 py-1 text-xs rounded
                    {{ $exam->status === 'published' ? 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200' : '' }}
                    {{ $exam->status === 'draft' ? 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200' : '' }}
                    {{ $exam->status === 'closed' ? 'bg-amber-100 dark:bg-amber-900 text-amber-800 dark:text-amber-200' : '' }}">
                    {{ ucfirst($exam->status) }}
                </span>
                @if ($exam->status === 'draft')
                    <form method="POST" action="{{ route('exams.publish', $exam) }}" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700">Terbitkan Ujian</button>
                    </form>
                @elseif ($exam->status === 'published')
                    <form method="POST" action="{{ route('exams.close', $exam) }}" class="inline" onsubmit="return confirm('Tutup ujian ini? Siswa tidak bisa lagi memulai ujian.');">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700">Tutup Ujian</button>
                    </form>
                @endif
            </div>

            {{-- Soal dalam ujian --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Soal dalam ujian ({{ $exam->examQuestions->count() }})</h3>
                @if ($exam->examQuestions->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada soal. Tambahkan soal manual atau acak dari bank soal di bawah.</p>
                @else
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">#</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Soal</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Jenis</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Bobot</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Versi</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($exam->examQuestions as $i => $eq)
                                <tr>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $i + 1 }}</td>
                                    <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ Str::limit($eq->question->content ?? '(soal dihapus)', 90) }}</td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $eq->question?->typeLabel() ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        @if ($exam->status === 'draft')
                                            <form method="POST" action="{{ route('exams.update-weight', [$exam, $eq->id]) }}" class="flex gap-1">
                                                @csrf @method('PATCH')
                                                <input type="number" name="weight" step="0.25" min="0.25" max="100" value="{{ $eq->weight }}" class="w-20 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm px-2 py-1">
                                                <button type="submit" class="text-indigo-600 text-xs hover:underline">Simpan</button>
                                            </form>
                                        @else
                                            <span class="text-gray-700 dark:text-gray-300">{{ number_format($eq->weight, 2) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-gray-700 dark:text-gray-300">v{{ $eq->question_version }}</td>
                                    <td class="px-3 py-2 text-right">
                                        @if ($exam->status === 'draft')
                                            <form method="POST" action="{{ route('exams.remove-question', [$exam, $eq->id]) }}" class="inline" onsubmit="return confirm('Lepas soal ini dari ujian?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 text-xs hover:underline">Lepas</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if ($exam->status === 'draft')
                {{-- Tambah soal acak --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Tambah soal acak</h3>
                    <form method="POST" action="{{ route('exams.add-random', $exam) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Jumlah</label>
                            <input type="number" name="count" value="5" min="1" max="100" class="mt-1 w-24 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Kategori</label>
                            <select name="category_id" class="mt-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">
                                <option value="">— semua —</option>
                                @foreach (\App\Models\QuestionCategory::orderBy('name')->get() as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->displayName() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Kesukaran</label>
                            <select name="difficulty" class="mt-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">
                                <option value="">— semua —</option>
                                <option value="mudah">Mudah</option>
                                <option value="sedang">Sedang</option>
                                <option value="sukar">Sukar</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">Jenis</label>
                            <select name="type" class="mt-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">
                                <option value="">— semua MVP —</option>
                                @foreach (\App\Models\Question::MVP_TYPES as $t)
                                    <option value="{{ $t }}">{{ \App\Models\Question::TYPE_LABELS[$t] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Tambah Acak</button>
                    </form>
                </div>

                {{-- Tambah soal manual dari bank soal --}}
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Tambah soal manual dari bank soal</h3>
                    <form method="GET" action="{{ route('exams.show', $exam) }}" class="flex flex-wrap gap-2 mb-4">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari isi soal..." class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">
                        <select name="type" class="border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md text-sm">
                            <option value="">— semua jenis —</option>
                            @foreach (\App\Models\Question::MVP_TYPES as $t)
                                <option value="{{ $t }}" @selected(request('type') === $t)>{{ \App\Models\Question::TYPE_LABELS[$t] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-semibold text-gray-700 dark:text-gray-200 uppercase tracking-widest">Cari</button>
                    </form>

                    <form method="POST" action="{{ route('exams.add-questions', $exam) }}">
                        @csrf
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300"></th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Soal</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Jenis</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 dark:text-gray-300">Bobot</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($bankQuestions as $q)
                                    <tr>
                                        <td class="px-3 py-2"><input type="checkbox" name="question_ids[]" value="{{ $q->id }}"></td>
                                        <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ Str::limit($q->content, 100) }}</td>
                                        <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ $q->typeLabel() }}</td>
                                        <td class="px-3 py-2 text-gray-700 dark:text-gray-300">{{ number_format($q->weight, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Tidak ada soal yang cocok (atau semua sudah dipakai di ujian ini).</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="mt-3 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Tambah Soal Terpilih</button>
                            {{ $bankQuestions->links() }}
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
