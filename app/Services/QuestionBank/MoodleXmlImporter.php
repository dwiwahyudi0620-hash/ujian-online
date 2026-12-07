<?php

namespace App\Services\QuestionBank;

use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuestionOption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Impor soal dari berkas Moodle XML.
 *
 * Format yang didukung (berdasarkan pengalaman proyek ini dengan bank
 * soal Moodle): elemen <question> bertipe multichoice, truefalse,
 * matching, shortanswer, numerical, essay. Kunci jawaban dibaca dari
 * atribut `fraction` (100 = benar). Kategori dibaca dari <question
 * type="category"> terdekat sebelumnya.
 *
 * Berkas <file> base64 TIDAK disimpan ke database (gambar soal adalah
 * pengembangan lanjutan); berkas yang terlalu besar (> 1 MB per berkas
 * atau total base64 > 5 MB) dicatat sebagai peringatan agar impor
 * tidak gagal diam-diam dan tidak membebani database.
 */
class MoodleXmlImporter
{
    /** Ukuran maksimum satu berkas gambar yang masih dicatat (byte). */
    public const MAX_FILE_BYTES = 1048576; // 1 MB

    /** Batas total base64 dalam satu berkas XML (byte). */
    public const MAX_TOTAL_BASE64_BYTES = 5242880; // 5 MB

    /**
     * Impor dari isi XML (string).
     *
     * @return array{imported:int, skipped:int, errors:string[], warnings:string[], created_ids:int[]}
     */
    public function import(string $xmlContent, int $userId): array
    {
        $result = [
            'imported' => 0,
            'skipped' => 0,
            'errors' => [],
            'warnings' => [],
            'created_ids' => [],
        ];

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlContent);

        if ($xml === false) {
            $errors = array_map(fn ($e) => trim($e->message), libxml_get_errors());
            $result['errors'][] = 'Berkas XML tidak dapat dibaca: '.implode('; ', array_slice($errors, 0, 3));
            libxml_clear_errors();

            return $result;
        }

        // Peringatan bila total base64 sangat besar (pengalaman bank BIG TL XI:
        // 303 MB XML yang 302 MB-nya base64 gambar duplikat).
        $base64Total = 0;
        foreach ($xml->xpath('//file') as $fileNode) {
            $base64Total += strlen((string) $fileNode);
        }
        if ($base64Total > self::MAX_TOTAL_BASE64_BYTES) {
            $result['warnings'][] = sprintf(
                'Total data gambar base64 %.1f MB melebihi batas %.1f MB — semua berkas <file> dilewati dan soal tetap diimpor tanpa gambar.',
                $base64Total / 1048576, self::MAX_TOTAL_BASE64_BYTES / 1048576
            );
        }

        $currentCategory = null;
        $number = 0;

        foreach ($xml->question as $q) {
            $number++;
            $type = (string) $q['type'];

            if ($type === 'category') {
                $currentCategory = $this->resolveCategory($q);
                continue;
            }

            try {
                $created = $this->importQuestion($q, $type, $currentCategory, $userId, $result, $number);
                if ($created) {
                    $result['imported']++;
                    $result['created_ids'][] = $created->id;
                } else {
                    $result['skipped']++;
                }
            } catch (\Throwable $e) {
                $result['skipped']++;
                $result['errors'][] = "Soal ke-{$number}: ".$e->getMessage();
            }
        }

        return $result;
    }

    /**
     * Impor satu elemen <question>. Mengembalikan Question atau null
     * bila jenis tidak didukung (dicatat sebagai dilewati).
     */
    protected function importQuestion(\SimpleXMLElement $q, string $type, ?QuestionCategory $category, int $userId, array &$result, int $number): ?Question
    {
        $name = $this->plainText($q->name->text ?? '');
        $content = $this->plainText($q->questiontext->text ?? '');

        if ($content === '') {
            $result['errors'][] = "Soal ke-{$number}: teks soal kosong — dilewati.";

            return null;
        }

        // Beri label asal impor agar mudah dikenali.
        $content = '[Moodle] '.$content;

        $fileWarnings = $this->checkFiles($q, $result, $number);

        return DB::transaction(function () use ($q, $type, $name, $content, $category, $userId, $result, $number, $fileWarnings) {
            $common = [
                'content' => $content,
                'weight' => 1,
                'difficulty' => null,
                'status' => 'active',
                'created_by' => $userId,
                'question_category_id' => $category?->id,
                'tags' => ['moodle-import'],
            ];

            switch ($type) {
                case 'multichoice':
                    return $this->importMultichoice($q, $common);
                case 'truefalse':
                    return $this->importTrueFalse($q, $common);
                case 'matching':
                    return $this->importMatching($q, $common);
                case 'shortanswer':
                    return $this->importShortAnswer($q, $common);
                case 'numerical':
                    return $this->importNumerical($q, $common);
                case 'essay':
                    return Question::create(array_merge($common, [
                        'type' => 'esai',
                        'payload' => ['rubric_id' => null, 'source' => 'moodle', 'moodle_name' => $name],
                    ]));
                default:
                    $result['skipped']++;
                    $result['warnings'][] = "Soal ke-{$number} ('{$name}'): jenis Moodle '{$type}' belum didukung — dilewati.";

                    return null;
            }
        });
    }

    protected function importMultichoice(\SimpleXMLElement $q, array $common): Question
    {
        $single = strtolower((string) ($q->single ?? 'true')) !== 'false';
        $answers = [];
        foreach ($q->answer as $a) {
            $answers[] = [
                'text' => $this->plainText($a->text ?? ''),
                'fraction' => (float) ($a['fraction'] ?? 0),
            ];
        }
        $answers = array_values(array_filter($answers, fn ($a) => $a['text'] !== ''));
        $correctCount = count(array_filter($answers, fn ($a) => $a['fraction'] > 0));

        $isComplex = ! $single || $correctCount > 1;

        $question = Question::create(array_merge($common, [
            'type' => $isComplex ? 'pg_kompleks' : 'pilihan_ganda',
            'payload' => ['shuffle' => true, 'source' => 'moodle'],
        ]));

        $labels = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($answers as $i => $a) {
            QuestionOption::create([
                'question_id' => $question->id,
                'label' => $labels[$i] ?? (string) ($i + 1),
                'content' => $a['text'],
                'is_correct' => $a['fraction'] > 0,
                'sort_order' => $i,
            ]);
        }

        return $question;
    }

    protected function importTrueFalse(\SimpleXMLElement $q, array $common): Question
    {
        $correct = null;
        foreach ($q->answer as $a) {
            if ((float) ($a['fraction'] ?? 0) > 0) {
                $correct = strtolower(trim((string) ($a->text ?? ''))) === 'true';
            }
        }

        return Question::create(array_merge($common, [
            'type' => 'benar_salah',
            'answer_key' => ['correct' => $correct ?? true],
            'payload' => ['source' => 'moodle'],
        ]));
    }

    protected function importMatching(\SimpleXMLElement $q, array $common): Question
    {
        $pairs = [];
        foreach ($q->subquestion as $s) {
            $left = $this->plainText($s->text ?? '');
            $right = $this->plainText($s->answer->text ?? '');
            if ($left !== '' && $right !== '') {
                $pairs[] = ['left' => $left, 'right' => $right];
            }
        }

        if (count($pairs) < 2) {
            throw new \RuntimeException('soal menjodohkan butuh minimal 2 pasangan — dilewati.');
        }

        return Question::create(array_merge($common, [
            'type' => 'menjodohkan',
            'payload' => ['pairs' => $pairs, 'source' => 'moodle'],
        ]));
    }

    protected function importShortAnswer(\SimpleXMLElement $q, array $common): Question
    {
        $answers = [];
        foreach ($q->answer as $a) {
            if ((float) ($a['fraction'] ?? 0) > 0) {
                $text = trim((string) ($a->text ?? ''));
                if ($text !== '') {
                    $answers[] = $text;
                }
            }
        }

        return Question::create(array_merge($common, [
            'type' => 'isian_singkat',
            'answer_key' => ['answers' => $answers],
            'payload' => ['source' => 'moodle'],
        ]));
    }

    protected function importNumerical(\SimpleXMLElement $q, array $common): Question
    {
        $value = null;
        $tolerance = 0;
        foreach ($q->answer as $a) {
            if ((float) ($a['fraction'] ?? 0) > 0) {
                $value = (float) ($a->text ?? 0);
                $tolerance = (float) ($a->tolerance ?? 0);
            }
        }

        return Question::create(array_merge($common, [
            'type' => 'numerik',
            'answer_key' => ['value' => $value, 'tolerance' => $tolerance, 'unit' => null],
            'payload' => ['source' => 'moodle'],
        ]));
    }

    /**
     * Selesaikan kategori dari elemen <category>: ambil segmen terakhir
     * dari path (mis. $course$/top/Informatika → Informatika).
     */
    protected function resolveCategory(\SimpleXMLElement $q): ?QuestionCategory
    {
        $path = trim((string) ($q->category->text ?? ''));
        if ($path === '') {
            return null;
        }
        $parts = array_values(array_filter(explode('/', $path), fn ($p) => $p !== '' && $p !== '$course$' && $p !== 'top'));
        $name = end($parts) ?: $path;
        $name = Str::limit($name, 100, '');

        return QuestionCategory::firstOrCreate(['name' => $name]);
    }

    /**
     * Periksa elemen <file> pada soal: hitung ukuran dan beri peringatan
     * untuk berkas yang terlalu besar. Berkas TIDAK disimpan.
     */
    protected function checkFiles(\SimpleXMLElement $q, array &$result, int $number): int
    {
        $skipped = 0;
        foreach ($q->xpath('.//file') as $fileNode) {
            $size = strlen((string) $fileNode);
            // base64 ≈ 4/3 ukuran asli.
            $approx = (int) ($size * 0.75);
            if ($approx > self::MAX_FILE_BYTES) {
                $skipped++;
                $result['warnings'][] = sprintf(
                    "Soal ke-%d: berkas gambar '%s' (%.1f MB) dilewati — melebihi batas 1 MB per berkas.",
                    $number, (string) ($fileNode['name'] ?? 'tanpa nama'), $approx / 1048576
                );
            } else {
                $skipped++;
            }
        }

        return $skipped;
    }

    /**
     * Ambil teks polos dari simpul XML (hilangkan tag HTML Moodle).
     */
    protected function plainText($node): string
    {
        $text = trim(strip_tags((string) $node));
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/\s+/', ' ', $text);
    }
}
