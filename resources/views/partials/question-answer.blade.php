{{--
    Partial input jawaban satu soal (dipakai halaman ujian).
    Variabel: $question (dengan options), $display (dari
    ExamEngineService::displayData — tanpa kunci), $answer (jawaban
    tersimpan, boleh null), $number (nomor soal), $disabled (bool).
--}}
@php
    $qid = $question->id;
    $disabledAttr = ($disabled ?? false) ? 'disabled' : '';
    $ans = $answer ?? null;
@endphp

<div class="mt-4">
    @switch($question->type)
        @case('pilihan_ganda')
        @case('pg_kompleks')
            <div class="space-y-2">
                @foreach ($display['display_options'] as $opt)
                    <label class="flex items-start gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer">
                        <input type="{{ $question->type === 'pg_kompleks' ? 'checkbox' : 'radio' }}"
                               name="answers[{{ $qid }}]{{ $question->type === 'pg_kompleks' ? '[]' : '' }}"
                               value="{{ $opt['id'] }}"
                               {{ $disabledAttr }}
                               @checked($question->type === 'pg_kompleks'
                                   ? (is_array($ans) && in_array((string) $opt['id'], array_map('strval', $ans), true))
                                   : ((string) ($ans ?? '') === (string) $opt['id']))
                               class="mt-1 exam-answer">
                        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $opt['label'] ?? '' }}.</span>
                        <span class="text-gray-900 dark:text-gray-100">{{ $opt['content'] }}</span>
                    </label>
                @endforeach
            </div>
            @break

        @case('menjodohkan')
            <div class="space-y-2">
                @foreach ($display['display_pairs']['left'] as $i => $left)
                    <div class="flex flex-wrap items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">
                        <span class="text-gray-900 dark:text-gray-100 flex-1">{{ $i + 1 }}. {{ $left }}</span>
                        <select name="answers[{{ $qid }}][{{ $i }}]" {{ $disabledAttr }} class="exam-answer border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                            <option value="">— pilih pasangan —</option>
                            @foreach ($display['display_pairs']['right'] as $right)
                                <option value="{{ $right }}" @selected((($ans[$i] ?? $ans[(string) $i] ?? '') === $right))>{{ $right }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            @break

        @case('benar_salah')
            <div class="flex gap-4">
                <label class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer">
                    <input type="radio" name="answers[{{ $qid }}]" value="true" {{ $disabledAttr }} @checked(($ans === true || $ans === 'true' || $ans === '1' || $ans === 1)) class="exam-answer">
                    <span class="text-gray-900 dark:text-gray-100">Benar</span>
                </label>
                <label class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700 cursor-pointer">
                    <input type="radio" name="answers[{{ $qid }}]" value="false" {{ $disabledAttr }} @checked(($ans === false || $ans === 'false' || $ans === '0' || $ans === 0)) class="exam-answer">
                    <span class="text-gray-900 dark:text-gray-100">Salah</span>
                </label>
            </div>
            @break

        @case('isian_singkat')
            <input type="text" name="answers[{{ $qid }}]" value="{{ is_string($ans) ? $ans : '' }}" {{ $disabledAttr }}
                   placeholder="Tulis jawaban di sini..." class="exam-answer w-full max-w-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
            @break

        @case('esai')
            <textarea name="answers[{{ $qid }}]" rows="5" {{ $disabledAttr }}
                      placeholder="Tulis jawaban esai di sini..." class="exam-answer w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">{{ is_string($ans) ? $ans : '' }}</textarea>
            <p class="mt-1 text-xs text-gray-500">Esai dinilai manual oleh guru memakai rubrik.</p>
            @break

        @case('numerik')
            <input type="number" step="any" name="answers[{{ $qid }}]" value="{{ is_numeric($ans) ? $ans : '' }}" {{ $disabledAttr }}
                   placeholder="Masukkan angka..." class="exam-answer w-full max-w-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
            @break

        @case('kategorisasi')
            <div class="space-y-2">
                <p class="text-sm text-gray-600 dark:text-gray-300">Kategori: <strong>{{ implode(', ', $question->payload['categories'] ?? []) }}</strong></p>
                @foreach ($display['display_items'] as $item)
                    <div class="flex flex-wrap items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">
                        <span class="text-gray-900 dark:text-gray-100 flex-1">{{ $item['text'] }}</span>
                        <select name="answers[{{ $qid }}][{{ $item['index'] }}]" {{ $disabledAttr }} class="exam-answer border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm">
                            <option value="">— pilih kategori —</option>
                            @foreach ($question->payload['categories'] ?? [] as $cat)
                                <option value="{{ $cat }}" @selected((($ans[$item['index']] ?? $ans[(string) $item['index']] ?? '') === $cat))>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
            @break

        @case('mengurutkan')
            <div class="space-y-2">
                <p class="text-sm text-gray-600 dark:text-gray-300">Beri peringkat 1 sampai {{ count($display['display_items']) }} (1 = langkah pertama).</p>
                @foreach ($display['display_items'] as $item)
                    <div class="flex items-center gap-2 p-2 rounded border border-gray-200 dark:border-gray-700">
                        <input type="number" min="1" max="{{ count($display['display_items']) }}"
                               name="answers[{{ $qid }}][{{ $item['index'] }}]"
                               value="{{ $ans[$item['index']] ?? $ans[(string) $item['index']] ?? '' }}" {{ $disabledAttr }}
                               placeholder="1–{{ count($display['display_items']) }}"
                               class="exam-answer w-20 border-gray-300 dark:border-gray-700 dark:bg-gray-900 rounded-md shadow-sm text-sm text-center">
                        <span class="text-gray-900 dark:text-gray-100">{{ $item['text'] }}</span>
                    </div>
                @endforeach
            </div>
            @break

        @default
            <p class="text-sm text-gray-500">Jenis soal ini belum didukung di halaman ujian.</p>
    @endswitch
</div>
