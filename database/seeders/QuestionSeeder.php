<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionCategory;
use App\Models\QuestionOption;
use App\Models\Rubric;
use App\Models\RubricCriterion;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * 9 soal CONTOH (satu per jenis MVP) untuk menguji pratinjau, impor,
 * dan revisi bank soal.
 *
 * Soal-soal ini bertema Informatika/KKA UMUM — BUKAN soal ASAS asli
 * dan BUKAN dari bank soal e-learning. Semua diawali label "[CONTOH]"
 * dan tag "contoh" agar mudah dikenali dan dihapus sebelum produksi.
 */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent: lewati bila soal contoh sudah ada.
        if (Question::where('content', 'like', '[CONTOH]%')->count() >= 9) {
            $this->command->info('Soal contoh sudah ada — seeder dilewati.');

            return;
        }

        $guru = User::where('role', 'guru')->first()
            ?? User::where('role', 'super_admin')->first();

        $category = QuestionCategory::firstOrCreate(
            ['name' => 'Informatika Umum'],
            ['subject' => 'Informatika', 'description' => 'Kategori contoh untuk soal latihan umum.']
        );

        $rubric = Rubric::firstOrCreate(
            ['title' => 'Rubrik Esai Umum (Contoh)'],
            ['description' => 'Rubrik contoh untuk soal esai.']
        );
        RubricCriterion::firstOrCreate(
            ['rubric_id' => $rubric->id, 'criterion' => 'Kelengkapan jawaban'],
            ['max_score' => 5, 'descriptors' => ['0' => 'Tidak menjawab', '3' => 'Sebagian benar', '5' => 'Lengkap dan tepat']]
        );
        RubricCriterion::firstOrCreate(
            ['rubric_id' => $rubric->id, 'criterion' => 'Ketepatan konsep'],
            ['max_score' => 5, 'descriptors' => ['0' => 'Konsep salah', '3' => 'Konsep sebagian tepat', '5' => 'Konsep tepat']]
        );

        $base = [
            'status' => 'active',
            'created_by' => $guru?->id,
            'question_category_id' => $category->id,
            'tags' => ['contoh'],
        ];

        // 1. Pilihan ganda.
        $q = Question::create(array_merge($base, [
            'type' => 'pilihan_ganda',
            'content' => '[CONTOH] Manakah yang merupakan contoh bahasa pemrograman?',
            'payload' => ['shuffle' => true],
            'difficulty' => 'mudah',
            'weight' => 1,
        ]));
        $this->addOptions($q, [
            ['HTML', false], ['Python', true], ['CSS', false], ['HTTP', false],
        ]);

        // 2. PG kompleks.
        $q = Question::create(array_merge($base, [
            'type' => 'pg_kompleks',
            'content' => '[CONTOH] Manakah yang termasuk struktur kontrol dalam pemrograman? (Pilih semua yang benar.)',
            'payload' => ['shuffle' => true],
            'difficulty' => 'sedang',
            'weight' => 1,
        ]));
        $this->addOptions($q, [
            ['Perulangan for', true], ['Percabangan if', true],
            ['Perulangan while', true], ['Perintah print', false],
        ]);

        // 3. Menjodohkan.
        Question::create(array_merge($base, [
            'type' => 'menjodohkan',
            'content' => '[CONTOH] Jodohkan perangkat dengan fungsinya.',
            'payload' => ['pairs' => [
                ['left' => 'CPU', 'right' => 'Otak komputer'],
                ['left' => 'RAM', 'right' => 'Memori sementara'],
                ['left' => 'Hard disk', 'right' => 'Penyimpanan permanen'],
                ['left' => 'Monitor', 'right' => 'Perangkat keluaran'],
            ]],
            'difficulty' => 'mudah',
            'weight' => 1,
        ]));

        // 4. Benar / Salah.
        Question::create(array_merge($base, [
            'type' => 'benar_salah',
            'content' => '[CONTOH] Python adalah bahasa pemrograman yang menggunakan pengetikan statis (tipe data harus ditulis eksplisit).',
            'answer_key' => ['correct' => false],
            'difficulty' => 'sedang',
            'weight' => 1,
        ]));

        // 5. Isian singkat.
        Question::create(array_merge($base, [
            'type' => 'isian_singkat',
            'content' => '[CONTOH] Singkatan dari CPU adalah ....',
            'answer_key' => ['answers' => ['Central Processing Unit', 'central processing unit']],
            'difficulty' => 'mudah',
            'weight' => 1,
        ]));

        // 6. Esai.
        Question::create(array_merge($base, [
            'type' => 'esai',
            'content' => '[CONTOH] Jelaskan perbedaan antara RAM dan ROM beserta contoh penggunaannya dalam komputer.',
            'payload' => ['rubric_id' => $rubric->id],
            'difficulty' => 'sedang',
            'weight' => 10,
        ]));

        // 7. Numerik.
        Question::create(array_merge($base, [
            'type' => 'numerik',
            'content' => '[CONTOH] Berapa hasil dari 2 pangkat 10?',
            'answer_key' => ['value' => 1024, 'tolerance' => 0, 'unit' => null],
            'difficulty' => 'mudah',
            'weight' => 1,
        ]));

        // 8. Kategorisasi.
        Question::create(array_merge($base, [
            'type' => 'kategorisasi',
            'content' => '[CONTOH] Kelompokkan setiap item ke kategori yang tepat.',
            'payload' => [
                'categories' => ['Perangkat Keras', 'Perangkat Lunak'],
                'items' => [
                    ['text' => 'Mouse', 'category' => 'Perangkat Keras'],
                    ['text' => 'Monitor', 'category' => 'Perangkat Keras'],
                    ['text' => 'Windows', 'category' => 'Perangkat Lunak'],
                    ['text' => 'Linux', 'category' => 'Perangkat Lunak'],
                ],
            ],
            'difficulty' => 'mudah',
            'weight' => 1,
        ]));

        // 9. Mengurutkan.
        Question::create(array_merge($base, [
            'type' => 'mengurutkan',
            'content' => '[CONTOH] Urutkan langkah-langkah menulis dan menjalankan program sederhana.',
            'payload' => ['items' => [
                'Menulis kode program',
                'Menyimpan berkas program',
                'Menjalankan program',
                'Memperbaiki kesalahan bila ada',
            ]],
            'difficulty' => 'sedang',
            'weight' => 1,
        ]));

        $this->command->info('Soal contoh dibuat: 9 soal (satu per jenis MVP).');
    }

    protected function addOptions(Question $question, array $options): void
    {
        $labels = ['A', 'B', 'C', 'D', 'E', 'F'];
        foreach ($options as $i => [$content, $isCorrect]) {
            QuestionOption::create([
                'question_id' => $question->id,
                'label' => $labels[$i],
                'content' => $content,
                'is_correct' => $isCorrect,
                'sort_order' => $i,
            ]);
        }
    }
}
