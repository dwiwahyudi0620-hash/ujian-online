<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Pratinjau Soal
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('bank-soal.versions', $question) }}" class="inline-flex items-center px-3 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-200 uppercase tracking-widest hover:bg-gray-50">Riwayat v{{ $question->version }}</a>
                <a href="{{ route('bank-soal.edit', $question) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700">Ubah Soal</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-200 px-4 py-3 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if ($pendingRevision)
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200 px-4 py-3 rounded-md text-sm">
                    <strong>Perlu re-grade:</strong> revisi terakhir ({{ $pendingRevision->category }}, v{{ $pendingRevision->version_from }} → v{{ $pendingRevision->version_to }}) mengubah kunci/bobot — nilai attempt yang memakai soal ini perlu dihitung ulang. Mesin re-grade otomatis menyusul di minggu 6–8.
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap gap-2 mb-4">
                    <span class="px-2 py-1 text-xs bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200 rounded">{{ $question->typeLabel() }}</span>
                    <span class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded">Versi {{ $question->version }}</span>
                    @if ($question->category)
                        <span class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded">{{ $question->category->displayName() }}</span>
                    @endif
                    @if ($question->difficulty)
                        <span class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded">{{ ucfirst($question->difficulty) }}</span>
                    @endif
                    <span class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded">Bobot {{ number_format($question->weight, 2) }}</span>
                    @if ($question->status === 'archived')
                        <span class="px-2 py-1 text-xs bg-gray-300 dark:bg-gray-600 text-gray-800 dark:text-gray-100 rounded">Diarsipkan</span>
                    @endif
                    @if ($question->tags)
                        @foreach ($question->tags as $tag)
                            <span class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 rounded">#{{ $tag }}</span>
                        @endforeach
                    @endif
                </div>

                <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Tampilan pratinjau — opsi diacak seperti saat ujian. Kunci jawaban ditandai untuk guru.</p>

                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-5">
                    <p class="text-base font-medium text-gray-900 dark:text-gray-100 whitespace-pre-line">{{ $question->content }}</p>

                    <div class="mt-4">
                        @switch($question->type)
                            @case('pilihan_ganda')
                            @case('pg_kompleks')
                                <div class="space-y-2">
                                    @foreach ($displayOptions as $opt)
                                        <label class="flex items-start gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 {{ $opt->is_correct ? 'bg-green-50 dark:bg-green-900/20 border-green-300 dark:border-green-700' : '' }}">
                                            <input type="{{ $question->type === 'pg_kompleks' ? 'checkbox' : 'radio' }}" disabled class="mt-1">
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $opt->label }}.</span>
                                            <span class="text-gray-900 dark:text-gray-100">{{ $opt->content }}</span>
                                            @if ($opt->is_correct)
                                                <span class="ml-auto text-xs font-semibold text-green-700 dark:text-green-300">✓ Kunci</span>
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                @break

                            @case('menjodohkan')
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-2">
                                        @foreach ($question->payload['pairs'] ?? [] as $i => $pair)
                                            <div class="p-2 rounded border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100">{{ $i + 1 }}. {{ $pair['left'] }}</div>
                                        @endforeach
                                    </div>
                                    <div class="space-y-2">
                                        @foreach (collect($question->payload['pairs'] ?? [])->shuffle() as $pair)
                                            <div class="p-2 rounded border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100">{{ $pair['right'] }} <span class="text-xs text-green-700 dark:text-green-300">→ {{ $pair['left'] }}</span></div>
                                        @endforeach
                                    </div>
                                </div>
                                <p class="mt-2 text-xs text-gray-500">Kolom kanan diacak saat ujian; pasangan benar ditampilkan untuk guru.</p>
                                @break

                            @case('benar_salah')
                                <div class="flex gap-4">
                                    <span class="px-3 py-2 rounded border {{ ($question->answer_key['correct'] ?? false) ? 'bg-green-50 dark:bg-green-900/20 border-green-300 dark:border-green-700 font-semibold text-green-700 dark:text-green-300' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300' }}">Benar {{ ($question->answer_key['correct'] ?? false) ? '✓ Kunci' : '' }}</span>
                                    <span class="px-3 py-2 rounded border {{ ! ($question->answer_key['correct'] ?? false) ? 'bg-green-50 dark:bg-green-900/20 border-green-300 dark:border-green-700 font-semibold text-green-700 dark:text-green-300' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300' }}">Salah {{ ! ($question->answer_key['correct'] ?? false) ? '✓ Kunci' : '' }}</span>
                                </div>
                                @break

                            @case('isian_singkat')
                                <input type="text" disabled placeholder="Tulis jawaban di sini..." class="w-full max-w-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Jawaban yang diterima: <strong>{{ implode(' | ', $question->answer_key['answers'] ?? []) }}</strong></p>
                                @break

                            @case('esai')
                                <textarea disabled rows="4" placeholder="Tulis jawaban esai di sini..." class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm"></textarea>
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Dinilai manual dengan rubrik: <strong>{{ $question->payload['rubric_id'] ? 'Rubrik #' . $question->payload['rubric_id'] : 'tanpa rubrik' }}</strong></p>
                                @break

                            @case('numerik')
                                <input type="number" step="any" disabled placeholder="Masukkan angka..." class="w-full max-w-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Kunci: <strong>{{ $question->answer_key['value'] ?? '—' }}</strong> ± {{ $question->answer_key['tolerance'] ?? 0 }} {{ $question->answer_key['unit'] ?? '' }}</p>
                                @break

                            @case('kategorisasi')
                                <div class="space-y-3">
                                    <p class="text-sm text-gray-600 dark:text-gray-300">Kategori: <strong>{{ implode(', ', $question->payload['categories'] ?? []) }}</strong></p>
                                    @foreach ($question->payload['items'] ?? [] as $item)
                                        <div class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">
                                            <span class="text-gray-900 dark:text-gray-100">{{ $item['text'] }}</span>
                                            <span class="ml-auto text-xs font-semibold text-green-700 dark:text-green-300">→ {{ $item['category'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                @break

                            @case('mengurutkan')
                                <ol class="space-y-2 list-decimal list-inside">
                                    @foreach ($question->payload['items'] ?? [] as $item)
                                        <li class="p-2 rounded border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-gray-100">{{ $item }}</li>
                                    @endforeach
                                </ol>
                                <p class="mt-2 text-xs text-gray-500">Urutan di atas adalah urutan benar; saat ujian item ditampilkan acak.</p>
                                @break

                            @default
                                <p class="text-sm text-gray-500">Jenis soal ini belum memiliki tampilan pratinjau.</p>
                        @endswitch
                    </div>
                </div>

                <div class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                    Dibuat oleh {{ $question->creator?->name ?? '—' }} · {{ $question->created_at?->format('d M Y H:i') }} · Terakhir diubah {{ $question->updated_at?->format('d M Y H:i') }}
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 flex flex-wrap gap-3">
                <a href="{{ route('bank-soal.index') }}" class="text-sm text-gray-600 dark:text-gray-300 hover:underline">← Kembali ke Bank Soal</a>
                @if ($question->status === 'active')
                    <form method="POST" action="{{ route('bank-soal.archive', $question) }}" onsubmit="return confirm('Arsipkan soal ini? Soal tidak dihapus, hanya dinonaktifkan. Alasan arsip akan diminta.');" class="inline">
                        @csrf
                        <input type="hidden" name="reason" value="Diarsipkan dari halaman pratinjau.">
                        <button type="submit" class="text-sm text-amber-600 hover:underline">Arsipkan Soal</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('bank-soal.restore', $question) }}" class="inline">
                        @csrf
                        <button type="submit" class="text-sm text-green-600 hover:underline">Pulihkan ke Aktif</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
