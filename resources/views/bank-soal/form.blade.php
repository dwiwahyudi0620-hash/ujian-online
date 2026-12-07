@php
    $isEdit = $question !== null;
    $selType = old('type', $question?->type ?? 'pilihan_ganda');
    $payload = $question?->payload ?? [];
    $answerKey = $question?->answer_key ?? [];
    $oldOptions = old('options');
    if ($oldOptions === null && $question) {
        $oldOptions = $question->options->map(fn ($o) => ['content' => $o->content, 'is_correct' => $o->is_correct])->values()->all();
    }
    $oldOptions = $oldOptions ?? [['content' => '', 'is_correct' => false], ['content' => '', 'is_correct' => false]];
    $oldPairs = old('pairs', $payload['pairs'] ?? [['left' => '', 'right' => ''], ['left' => '', 'right' => '']]);
    $oldCatItems = old('cat_items', $payload['items'] ?? [['text' => '', 'category' => ''], ['text' => '', 'category' => '']]);
    $oldOrderItems = old('order_items', $payload['items'] ?? ['', '']);
    $oldAnswers = old('answers', isset($answerKey['answers']) ? implode("\n", $answerKey['answers']) : '');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ $isEdit ? 'Ubah Soal (v'.$question->version.')' : 'Buat Soal Baru' }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                @if ($errors->any())
                    <div class="mb-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-md text-sm">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ $isEdit ? route('bank-soal.update', $question) : route('bank-soal.store') }}" id="question-form">
                    @csrf
                    @if ($isEdit) @method('PUT') @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="type" value="Jenis Soal" />
                            <select id="type" name="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm" onchange="showTypeSection()">
                                @foreach ($mvpTypes as $t)
                                    <option value="{{ $t }}" @selected($selType === $t)>{{ $types[$t] }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="question_category_id" value="Kategori" />
                            <select id="question_category_id" name="question_category_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                                <option value="">— Tanpa kategori —</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected((int) old('question_category_id', $question?->question_category_id) === $cat->id)>{{ $cat->displayName() }}{{ $cat->subject ? ' ('.$cat->subject.')' : '' }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Kategori baru dibuat otomatis saat impor; untuk menambah manual, hubungi Admin.</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-input-label for="content" value="Teks Soal" />
                        <textarea id="content" name="content" rows="3" required class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">{{ old('content', $question?->content) }}</textarea>
                        <x-input-error :messages="$errors->get('content')" class="mt-2" />
                    </div>

                    {{-- ===== PILIHAN GANDA / PG KOMPLEKS ===== --}}
                    <div id="section-pilihan_ganda" class="type-section mt-4 hidden">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Opsi jawaban <span class="text-gray-500 font-normal">(tandai opsi yang benar; urutan diacak saat ujian)</span></p>
                        <div id="options-list" class="space-y-2">
                            @foreach ($oldOptions as $i => $opt)
                                <div class="flex items-center gap-2 option-row">
                                    <span class="w-6 text-center font-semibold text-gray-600 dark:text-gray-300">{{ chr(65 + $i) }}</span>
                                    <input type="text" name="options[{{ $i }}][content]" value="{{ $opt['content'] ?? '' }}" placeholder="Isi opsi..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <label class="flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                        <input type="radio" name="correct_option" value="{{ $i }}" @checked(($opt['is_correct'] ?? false) || (int) old('correct_option', -1) === $i) class="pg-correct-radio"> Benar
                                    </label>
                                    <button type="button" onclick="this.closest('.option-row').remove()" class="text-red-600 hover:text-red-800 text-sm px-1" title="Hapus opsi">✕</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" onclick="addOptionRow()" class="mt-2 text-sm text-indigo-600 hover:underline">+ Tambah opsi</button>
                    </div>

                    <div id="section-pg_kompleks" class="type-section mt-4 hidden">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Opsi jawaban <span class="text-gray-500 font-normal">(boleh lebih dari satu benar — nilai parsial per opsi benar)</span></p>
                        <div id="options-list-complex" class="space-y-2">
                            @foreach ($oldOptions as $i => $opt)
                                <div class="flex items-center gap-2 option-row">
                                    <span class="w-6 text-center font-semibold text-gray-600 dark:text-gray-300">{{ chr(65 + $i) }}</span>
                                    <input type="text" name="options[{{ $i }}][content]" value="{{ $opt['content'] ?? '' }}" placeholder="Isi opsi..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <label class="flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                        <input type="checkbox" name="correct_options[]" value="{{ $i }}" @checked($opt['is_correct'] ?? false) class="pg-correct-check"> Benar
                                    </label>
                                    <button type="button" onclick="this.closest('.option-row').remove()" class="text-red-600 hover:text-red-800 text-sm px-1" title="Hapus opsi">✕</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" onclick="addOptionRowComplex()" class="mt-2 text-sm text-indigo-600 hover:underline">+ Tambah opsi</button>
                    </div>

                    {{-- ===== MENJODOHKAN ===== --}}
                    <div id="section-menjodohkan" class="type-section mt-4 hidden">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pasangan (kiri ↔ kanan) <span class="text-gray-500 font-normal">(kolom kanan diacak saat ujian)</span></p>
                        <div id="pairs-list" class="space-y-2">
                            @foreach ($oldPairs as $i => $pair)
                                <div class="flex items-center gap-2 pair-row">
                                    <input type="text" name="pairs[{{ $i }}][left]" value="{{ $pair['left'] ?? '' }}" placeholder="Pernyataan / istilah..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <span class="text-gray-500">↔</span>
                                    <input type="text" name="pairs[{{ $i }}][right]" value="{{ $pair['right'] ?? '' }}" placeholder="Pasangan benar..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <button type="button" onclick="this.closest('.pair-row').remove()" class="text-red-600 hover:text-red-800 text-sm px-1" title="Hapus pasangan">✕</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" onclick="addPairRow()" class="mt-2 text-sm text-indigo-600 hover:underline">+ Tambah pasangan</button>
                    </div>

                    {{-- ===== BENAR / SALAH ===== --}}
                    <div id="section-benar_salah" class="type-section mt-4 hidden">
                        <x-input-label value="Kunci jawaban" />
                        <div class="mt-2 flex gap-4">
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="radio" name="correct_bool" value="true" @checked(old('correct_bool', ($answerKey['correct'] ?? true) ? 'true' : 'false') === 'true')> Benar
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="radio" name="correct_bool" value="false" @checked(old('correct_bool', ($answerKey['correct'] ?? true) ? 'true' : 'false') === 'false')> Salah
                            </label>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Teks soal di atas adalah pernyataannya.</p>
                    </div>

                    {{-- ===== ISIAN SINGKAT ===== --}}
                    <div id="section-isian_singkat" class="type-section mt-4 hidden">
                        <x-input-label for="answers" value="Jawaban yang diterima (satu per baris)" />
                        <textarea id="answers" name="answers" rows="3" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm" placeholder="Central Processing Unit&#10;CPU">{{ $oldAnswers }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Pencocokan tidak membedakan huruf besar/kecil dan toleransi spasi.</p>
                    </div>

                    {{-- ===== ESAI ===== --}}
                    <div id="section-esai" class="type-section mt-4 hidden">
                        <x-input-label for="rubric_id" value="Rubrik penilaian" />
                        <select id="rubric_id" name="rubric_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                            <option value="">— Tanpa rubrik (nilai manual bebas) —</option>
                            @foreach ($rubrics as $rubric)
                                <option value="{{ $rubric->id }}" @selected((int) old('rubric_id', $payload['rubric_id'] ?? 0) === $rubric->id)>{{ $rubric->title }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Esai dinilai manual oleh guru memakai rubrik (antarmuka penilai menyusul di minggu 6–8).</p>
                    </div>

                    {{-- ===== NUMERIK ===== --}}
                    <div id="section-numerik" class="type-section mt-4 hidden">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="numeric_value" value="Angka benar" />
                                <input type="number" step="any" id="numeric_value" name="numeric_value" value="{{ old('numeric_value', $answerKey['value'] ?? '') }}" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                            </div>
                            <div>
                                <x-input-label for="numeric_tolerance" value="Toleransi (±)" />
                                <input type="number" step="any" min="0" id="numeric_tolerance" name="numeric_tolerance" value="{{ old('numeric_tolerance', $answerKey['tolerance'] ?? 0) }}" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                            </div>
                            <div>
                                <x-input-label for="numeric_unit" value="Satuan (opsional)" />
                                <input type="text" id="numeric_unit" name="numeric_unit" value="{{ old('numeric_unit', $answerKey['unit'] ?? '') }}" placeholder="mis. cm" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                            </div>
                        </div>
                    </div>

                    {{-- ===== KATEGORISASI ===== --}}
                    <div id="section-kategorisasi" class="type-section mt-4 hidden">
                        <x-input-label for="categories" value="Kategori (dipisah koma)" />
                        <input type="text" id="categories" name="categories" value="{{ old('categories', isset($payload['categories']) ? implode(', ', $payload['categories']) : '') }}" placeholder="Perangkat Keras, Perangkat Lunak" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm" oninput="refreshCatDatalist()">
                        <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Item &amp; kategori benarnya</p>
                        <datalist id="cat-datalist"></datalist>
                        <div id="cat-items-list" class="space-y-2">
                            @foreach ($oldCatItems as $i => $item)
                                <div class="flex items-center gap-2 cat-item-row">
                                    <input type="text" name="cat_items[{{ $i }}][text]" value="{{ $item['text'] ?? '' }}" placeholder="Item..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <input type="text" name="cat_items[{{ $i }}][category]" value="{{ $item['category'] ?? '' }}" list="cat-datalist" placeholder="Kategori..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <button type="button" onclick="this.closest('.cat-item-row').remove()" class="text-red-600 hover:text-red-800 text-sm px-1" title="Hapus item">✕</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" onclick="addCatItemRow()" class="mt-2 text-sm text-indigo-600 hover:underline">+ Tambah item</button>
                    </div>

                    {{-- ===== MENGURUTKAN ===== --}}
                    <div id="section-mengurutkan" class="type-section mt-4 hidden">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Langkah / item dalam <strong>urutan yang benar</strong> <span class="text-gray-500 font-normal">(diacak tampilannya saat ujian)</span></p>
                        <div id="order-items-list" class="space-y-2">
                            @foreach ($oldOrderItems as $i => $item)
                                <div class="flex items-center gap-2 order-item-row">
                                    <span class="w-6 text-center font-semibold text-gray-600 dark:text-gray-300">{{ $i + 1 }}.</span>
                                    <input type="text" name="order_items[{{ $i }}]" value="{{ is_string($item) ? $item : '' }}" placeholder="Langkah {{ $i + 1 }}..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">
                                    <button type="button" onclick="this.closest('.order-item-row').remove()" class="text-red-600 hover:text-red-800 text-sm px-1" title="Hapus langkah">✕</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" onclick="addOrderRow()" class="mt-2 text-sm text-indigo-600 hover:underline">+ Tambah langkah</button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                        <div>
                            <x-input-label for="difficulty" value="Tingkat Kesukaran" />
                            <select id="difficulty" name="difficulty" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                                <option value="">— Belum ditentukan —</option>
                                @foreach (['mudah', 'sedang', 'sukar'] as $d)
                                    <option value="{{ $d }}" @selected(old('difficulty', $question?->difficulty) === $d)>{{ ucfirst($d) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="weight" value="Bobot / Skor Maks" />
                            <input type="number" step="0.25" min="0.25" max="100" id="weight" name="weight" value="{{ old('weight', $question?->weight ?? 1) }}" required class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                        </div>
                        <div>
                            <x-input-label for="tags" value="Tag (dipisah koma)" />
                            <input type="text" id="tags" name="tags" value="{{ old('tags', $question?->tags ? implode(', ', $question->tags) : '') }}" placeholder="contoh: fungsi, bab-3" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                        </div>
                    </div>

                    @if ($isEdit)
                        <div class="mt-6 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-md p-4">
                            <x-input-label for="revision_reason" value="Alasan revisi (wajib — v5 §3.4)" />
                            <textarea id="revision_reason" name="revision_reason" rows="2" required class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm" placeholder="Contoh: Kunci B seharusnya C — laporan siswa + verifikasi guru.">{{ old('revision_reason') }}</textarea>
                            <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">Versi lama soal tersimpan otomatis. Perubahan kunci/bobot/pembatalan akan ditandai "perlu re-grade".</p>
                            <x-input-error :messages="$errors->get('revision_reason')" class="mt-2" />
                            <div class="mt-3">
                                <x-input-label for="status" value="Status" />
                                <select id="status" name="status" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm">
                                    <option value="active" @selected(old('status', $question->status) === 'active')>Aktif</option>
                                    <option value="archived" @selected(old('status', $question->status) === 'archived')>Diarsipkan</option>
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center gap-3 mt-6">
                        <x-primary-button>{{ $isEdit ? 'Simpan Revisi' : 'Simpan Soal' }}</x-primary-button>
                        <a href="{{ $isEdit ? route('bank-soal.show', $question) : route('bank-soal.index') }}" class="text-sm text-gray-600 dark:text-gray-300 hover:underline">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTypeSection() {
            const type = document.getElementById('type').value;
            document.querySelectorAll('.type-section').forEach(el => el.classList.add('hidden'));
            const section = document.getElementById('section-' + type);
            if (section) section.classList.remove('hidden');
        }
        function nextIndex(containerId) {
            return document.querySelectorAll('#' + containerId + ' > div').length;
        }
        function addOptionRow() {
            const i = nextIndex('options-list');
            const letter = String.fromCharCode(65 + i);
            document.getElementById('options-list').insertAdjacentHTML('beforeend',
                '<div class="flex items-center gap-2 option-row">' +
                '<span class="w-6 text-center font-semibold text-gray-600 dark:text-gray-300">' + letter + '</span>' +
                '<input type="text" name="options[' + i + '][content]" placeholder="Isi opsi..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<label class="flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap"><input type="radio" name="correct_option" value="' + i + '"> Benar</label>' +
                '<button type="button" onclick="this.closest(\'.option-row\').remove()" class="text-red-600 hover:text-red-800 text-sm px-1">✕</button></div>');
        }
        function addOptionRowComplex() {
            const i = nextIndex('options-list-complex');
            const letter = String.fromCharCode(65 + i);
            document.getElementById('options-list-complex').insertAdjacentHTML('beforeend',
                '<div class="flex items-center gap-2 option-row">' +
                '<span class="w-6 text-center font-semibold text-gray-600 dark:text-gray-300">' + letter + '</span>' +
                '<input type="text" name="options[' + i + '][content]" placeholder="Isi opsi..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<label class="flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap"><input type="checkbox" name="correct_options[]" value="' + i + '"> Benar</label>' +
                '<button type="button" onclick="this.closest(\'.option-row\').remove()" class="text-red-600 hover:text-red-800 text-sm px-1">✕</button></div>');
        }
        function addPairRow() {
            const i = nextIndex('pairs-list');
            document.getElementById('pairs-list').insertAdjacentHTML('beforeend',
                '<div class="flex items-center gap-2 pair-row">' +
                '<input type="text" name="pairs[' + i + '][left]" placeholder="Pernyataan / istilah..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<span class="text-gray-500">↔</span>' +
                '<input type="text" name="pairs[' + i + '][right]" placeholder="Pasangan benar..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<button type="button" onclick="this.closest(\'.pair-row\').remove()" class="text-red-600 hover:text-red-800 text-sm px-1">✕</button></div>');
        }
        function addCatItemRow() {
            const i = nextIndex('cat-items-list');
            document.getElementById('cat-items-list').insertAdjacentHTML('beforeend',
                '<div class="flex items-center gap-2 cat-item-row">' +
                '<input type="text" name="cat_items[' + i + '][text]" placeholder="Item..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<input type="text" name="cat_items[' + i + '][category]" list="cat-datalist" placeholder="Kategori..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<button type="button" onclick="this.closest(\'.cat-item-row\').remove()" class="text-red-600 hover:text-red-800 text-sm px-1">✕</button></div>');
        }
        function addOrderRow() {
            const i = nextIndex('order-items-list');
            document.getElementById('order-items-list').insertAdjacentHTML('beforeend',
                '<div class="flex items-center gap-2 order-item-row">' +
                '<span class="w-6 text-center font-semibold text-gray-600 dark:text-gray-300">' + (i + 1) + '.</span>' +
                '<input type="text" name="order_items[' + i + ']" placeholder="Langkah ' + (i + 1) + '..." class="flex-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm">' +
                '<button type="button" onclick="this.closest(\'.order-item-row\').remove()" class="text-red-600 hover:text-red-800 text-sm px-1">✕</button></div>');
        }
        function refreshCatDatalist() {
            const cats = document.getElementById('categories').value.split(',').map(s => s.trim()).filter(Boolean);
            document.getElementById('cat-datalist').innerHTML = cats.map(c => '<option value="' + c.replace(/"/g, '&quot;') + '">').join('');
        }
        showTypeSection();
        refreshCatDatalist();
    </script>
</x-app-layout>
