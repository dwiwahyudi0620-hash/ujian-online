<?php

namespace App\Services\QuestionBank;

use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuestionOption;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Impor soal dari berkas Excel (.xlsx).
 *
 * Kolom template (baris 1 = header):
 *   Jenis | Pertanyaan | Opsi A | Opsi B | Opsi C | Opsi D | Opsi E |
 *   Kunci | Data Tambahan | Skor | Kategori | Kesukaran | Tag
 *
 * Format Kunci & Data Tambahan per jenis (lihat sheet "Petunjuk"
 * pada template):
 * - pilihan_ganda : Kunci = huruf (mis. B)
 * - pg_kompleks   : Kunci = huruf dipisah koma (mis. A,C)
 * - benar_salah   : Kunci = Benar / Salah
 * - isian_singkat : Kunci = jawaban dipisah | (mis. CPU|Central Processing Unit)
 * - numerik       : Kunci = angka benar; Data Tambahan = toleransi
 * - esai          : Kunci dikosongkan (dinilai rubrik)
 * - menjodohkan   : Data Tambahan = kiri=kanan | kiri=kanan
 * - kategorisasi  : Data Tambahan = Kategori: item1, item2; Kategori: item3
 * - mengurutkan   : Data Tambahan = langkah1 | langkah2 | langkah3 (urutan benar)
 */
class ExcelImporter
{
    /** Jenis yang dikenali pada kolom Jenis. */
    public const TYPE_ALIASES = [
        'pilihan_ganda' => 'pilihan_ganda',
        'pg' => 'pilihan_ganda',
        'pilihan ganda' => 'pilihan_ganda',
        'pg_kompleks' => 'pg_kompleks',
        'pg kompleks' => 'pg_kompleks',
        'multi-respons' => 'pg_kompleks',
        'menjodohkan' => 'menjodohkan',
        'benar_salah' => 'benar_salah',
        'benar/salah' => 'benar_salah',
        'isian_singkat' => 'isian_singkat',
        'isian singkat' => 'isian_singkat',
        'esai' => 'esai',
        'uraian' => 'esai',
        'numerik' => 'numerik',
        'kategorisasi' => 'kategorisasi',
        'mengurutkan' => 'mengurutkan',
    ];

    /**
     * Impor dari berkas .xlsx.
     *
     * @return array{imported:int, skipped:int, errors:string[], warnings:string[], created_ids:int[]}
     */
    public function import(string $filePath, int $userId): array
    {
        $result = [
            'imported' => 0,
            'skipped' => 0,
            'errors' => [],
            'warnings' => [],
            'created_ids' => [],
        ];

        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (\Throwable $e) {
            $result['errors'][] = 'Berkas Excel tidak dapat dibaca: '.$e->getMessage();

            return $result;
        }

        $sheet = $spreadsheet->getSheet(0);
        $rows = $sheet->toArray(null, true, true, true);

        if (count($rows) < 2) {
            $result['errors'][] = 'Berkas kosong — tidak ada baris soal di bawah header.';

            return $result;
        }

        $rowNumber = 0;
        foreach ($rows as $row) {
            $rowNumber++;
            if ($rowNumber === 1) {
                continue; // header
            }

            $content = trim((string) ($row['B'] ?? ''));
            if ($content === '') {
                continue; // baris kosong dilewati diam-diam
            }

            try {
                $question = $this->importRow($row, $userId);
                if ($question) {
                    $result['imported']++;
                    $result['created_ids'][] = $question->id;
                } else {
                    $result['skipped']++;
                }
            } catch (\Throwable $e) {
                $result['skipped']++;
                $result['errors'][] = "Baris {$rowNumber}: ".$e->getMessage();
            }
        }

        return $result;
    }

    protected function importRow(array $row, int $userId): ?Question
    {
        $typeRaw = strtolower(trim((string) ($row['A'] ?? '')));
        $type = self::TYPE_ALIASES[$typeRaw] ?? null;
        if (! $type) {
            throw new \RuntimeException("jenis '{$row['A']}' tidak dikenali.");
        }

        $content = trim((string) ($row['B'] ?? ''));
        $key = trim((string) ($row['H'] ?? ''));
        $extra = trim((string) ($row['I'] ?? ''));
        $weight = (float) ($row['J'] ?? 1) ?: 1;
        $categoryName = trim((string) ($row['K'] ?? ''));
        $difficulty = strtolower(trim((string) ($row['L'] ?? '')));
        $tagsRaw = trim((string) ($row['M'] ?? ''));

        $difficulty = in_array($difficulty, Question::DIFFICULTIES, true) ? $difficulty : null;
        $tags = array_values(array_filter(array_map('trim', explode(',', $tagsRaw))));
        $tags[] = 'excel-import';

        $category = $categoryName !== ''
            ? QuestionCategory::firstOrCreate(['name' => $categoryName])
            : null;

        $common = [
            'content' => $content,
            'weight' => $weight,
            'difficulty' => $difficulty,
            'status' => 'active',
            'created_by' => $userId,
            'question_category_id' => $category?->id,
            'tags' => $tags,
        ];

        return DB::transaction(function () use ($type, $row, $key, $extra, $common) {
            $options = [];
            foreach (['C', 'D', 'E', 'F', 'G'] as $col) {
                $text = trim((string) ($row[$col] ?? ''));
                if ($text !== '') {
                    $options[] = $text;
                }
            }

            switch ($type) {
                case 'pilihan_ganda':
                case 'pg_kompleks':
                    return $this->importChoice($type, $options, $key, $common);
                case 'benar_salah':
                    return Question::create(array_merge($common, [
                        'type' => 'benar_salah',
                        'answer_key' => ['correct' => in_array(strtolower($key), ['benar', 'true', 'b', '1'], true)],
                        'payload' => ['source' => 'excel'],
                    ]));
                case 'isian_singkat':
                    $answers = array_values(array_filter(array_map('trim', explode('|', $key))));
                    if ($answers === []) {
                        throw new \RuntimeException('isian singkat butuh minimal 1 jawaban pada kolom Kunci.');
                    }

                    return Question::create(array_merge($common, [
                        'type' => 'isian_singkat',
                        'answer_key' => ['answers' => $answers],
                        'payload' => ['source' => 'excel'],
                    ]));
                case 'esai':
                    return Question::create(array_merge($common, [
                        'type' => 'esai',
                        'payload' => ['rubric_id' => null, 'source' => 'excel'],
                    ]));
                case 'numerik':
                    if (! is_numeric($key)) {
                        throw new \RuntimeException("kunci numerik harus angka, didapat '{$key}'.");
                    }

                    return Question::create(array_merge($common, [
                        'type' => 'numerik',
                        'answer_key' => ['value' => (float) $key, 'tolerance' => (float) $extra ?: 0, 'unit' => null],
                        'payload' => ['source' => 'excel'],
                    ]));
                case 'menjodohkan':
                    return $this->importMatching($extra, $common);
                case 'kategorisasi':
                    return $this->importCategorization($extra, $common);
                case 'mengurutkan':
                    return $this->importOrdering($extra, $common);
                default:
                    throw new \RuntimeException("jenis '{$type}' belum didukung impor Excel.");
            }
        });
    }

    protected function importChoice(string $type, array $options, string $key, array $common): Question
    {
        if (count($options) < 2) {
            throw new \RuntimeException('pilihan ganda butuh minimal 2 opsi (kolom Opsi A–E).');
        }

        $labels = ['A', 'B', 'C', 'D', 'E'];
        $correctLetters = array_map('strtoupper', array_map('trim', explode(',', $key)));
        $correctLetters = array_values(array_filter($correctLetters, fn ($l) => in_array($l, $labels, true)));

        if ($correctLetters === []) {
            throw new \RuntimeException("kunci '{$key}' tidak berisi huruf opsi yang valid (A–E).");
        }
        if ($type === 'pilihan_ganda' && count($correctLetters) !== 1) {
            throw new \RuntimeException('pilihan ganda butuh tepat 1 kunci; untuk beberapa kunci pakai pg_kompleks.');
        }

        $question = Question::create(array_merge($common, [
            'type' => $type,
            'payload' => ['shuffle' => true, 'source' => 'excel'],
        ]));

        foreach ($options as $i => $text) {
            QuestionOption::create([
                'question_id' => $question->id,
                'label' => $labels[$i],
                'content' => $text,
                'is_correct' => in_array($labels[$i], $correctLetters, true),
                'sort_order' => $i,
            ]);
        }

        return $question;
    }

    protected function importMatching(string $extra, array $common): Question
    {
        $pairs = [];
        foreach (explode('|', $extra) as $part) {
            $part = trim($part);
            if ($part === '' || ! str_contains($part, '=')) {
                continue;
            }
            [$left, $right] = array_map('trim', explode('=', $part, 2));
            if ($left !== '' && $right !== '') {
                $pairs[] = ['left' => $left, 'right' => $right];
            }
        }
        if (count($pairs) < 2) {
            throw new \RuntimeException('menjodohkan butuh minimal 2 pasangan pada Data Tambahan (format: kiri=kanan | kiri=kanan).');
        }

        return Question::create(array_merge($common, [
            'type' => 'menjodohkan',
            'payload' => ['pairs' => $pairs, 'source' => 'excel'],
        ]));
    }

    protected function importCategorization(string $extra, array $common): Question
    {
        $categories = [];
        $items = [];
        foreach (explode(';', $extra) as $group) {
            $group = trim($group);
            if ($group === '' || ! str_contains($group, ':')) {
                continue;
            }
            [$cat, $list] = array_map('trim', explode(':', $group, 2));
            if ($cat === '' || $list === '') {
                continue;
            }
            $categories[] = $cat;
            foreach (explode(',', $list) as $item) {
                $item = trim($item);
                if ($item !== '') {
                    $items[] = ['text' => $item, 'category' => $cat];
                }
            }
        }
        if (count($categories) < 2 || count($items) < 2) {
            throw new \RuntimeException('kategorisasi butuh minimal 2 kategori dan 2 item pada Data Tambahan (format: Kategori: item1, item2; Kategori: item3).');
        }

        return Question::create(array_merge($common, [
            'type' => 'kategorisasi',
            'payload' => ['categories' => $categories, 'items' => $items, 'source' => 'excel'],
        ]));
    }

    protected function importOrdering(string $extra, array $common): Question
    {
        $items = array_values(array_filter(array_map('trim', explode('|', $extra))));
        if (count($items) < 2) {
            throw new \RuntimeException('mengurutkan butuh minimal 2 langkah pada Data Tambahan (dipisah | dalam urutan benar).');
        }

        return Question::create(array_merge($common, [
            'type' => 'mengurutkan',
            'payload' => ['items' => $items, 'source' => 'excel'],
        ]));
    }
}
