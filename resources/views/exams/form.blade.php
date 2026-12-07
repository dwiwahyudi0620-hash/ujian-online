<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $exam->exists ? 'Ubah Ujian' : 'Buat Ujian Baru' }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                @if ($errors->any())
                    <div class="mb-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                        @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ $exam->exists ? route('exams.update', $exam) : route('exams.store') }}" class="space-y-5">
                    @csrf
                    @if ($exam->exists) @method('PUT') @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Judul ujian</label>
                        <input type="text" name="title" value="{{ old('title', $exam->title) }}" required
                               class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mapel / mata pelajaran</label>
                        <input type="text" name="subject" value="{{ old('subject', $exam->subject) }}" required
                               class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi (opsional)</label>
                        <textarea name="description" rows="3" class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">{{ old('description', $exam->description) }}</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Durasi (menit)</label>
                            <input type="number" name="duration_minutes" value="{{ old('duration_minutes', $exam->duration_minutes ?? 90) }}" min="1" max="600" required
                                   class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Batas percobaan per siswa</label>
                            <input type="number" name="max_attempts" value="{{ old('max_attempts', $exam->settings['max_attempts'] ?? 1) }}" min="1" max="10" required
                                   class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mulai (opsional)</label>
                            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $exam->starts_at?->format('Y-m-d\TH:i')) }}"
                                   class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Selesai (opsional)</label>
                            <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $exam->ends_at?->format('Y-m-d\TH:i')) }}"
                                   class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Token sesi (opsional)</label>
                        <input type="text" name="token" value="{{ old('token', $exam->token) }}"
                               class="mt-1 w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                        <p class="mt-1 text-xs text-gray-500">Token dipakai untuk paket soal offline dan pengenal sesi ujian.</p>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $exam->settings['shuffle_questions'] ?? true))>
                        Acak urutan soal per siswa
                    </label>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">
                            {{ $exam->exists ? 'Simpan Perubahan' : 'Buat Ujian (Draft)' }}
                        </button>
                        <a href="{{ $exam->exists ? route('exams.show', $exam) : route('exams.index') }}" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-300 hover:underline">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
