<?php

namespace App\Services\QuestionBank;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Pembuat template Excel kosong untuk impor bank soal.
 * Sheet "Soal" berisi header + contoh format di baris petunjuk;
 * sheet "Petunjuk" menjelaskan format Kunci & Data Tambahan per jenis.
 */
class ExcelTemplate
{
    public const HEADERS = [
        'Jenis', 'Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E',
        'Kunci', 'Data Tambahan', 'Skor', 'Kategori', 'Kesukaran', 'Tag',
    ];

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Soal');

        $col = 'A';
        foreach (self::HEADERS as $header) {
            $sheet->setCellValue($col.'1', $header);
            $sheet->getStyle($col.'1')->getFont()->setBold(true);
            $col++;
        }
        $sheet->getStyle('A1:M1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF1B2A4A');
        $sheet->getStyle('A1:M1')->getFont()->getColor()->setARGB('FFFFFFFF');

        foreach (range('A', 'M') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }
        $sheet->getColumnDimension('B')->setWidth(60);
        $sheet->getColumnDimension('I')->setWidth(50);
        $sheet->freezePane('A2');

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $lines = [
            ['TEMPLATE IMPOR BANK SOAL — Aplikasi Ujian Online'],
            [''],
            ['Isi sheet "Soal" mulai baris 2. Satu baris = satu soal. Baris kosong dilewati.'],
            ['Kolom Jenis (wajib): pilihan_ganda, pg_kompleks, menjodohkan, benar_salah, isian_singkat, esai, numerik, kategorisasi, mengurutkan.'],
            ['Kolom Pertanyaan (wajib): teks soal.'],
            ['Kolom Opsi A–E: hanya untuk pilihan_ganda / pg_kompleks (minimal 2 opsi).'],
            ['Kolom Kunci & Data Tambahan per jenis:'],
            ['  pilihan_ganda : Kunci = satu huruf, mis. B'],
            ['  pg_kompleks   : Kunci = huruf dipisah koma, mis. A,C'],
            ['  benar_salah   : Kunci = Benar atau Salah'],
            ['  isian_singkat : Kunci = jawaban dipisah |, mis. CPU|Central Processing Unit'],
            ['  esai          : Kunci dikosongkan (dinilai dengan rubrik)'],
            ['  numerik       : Kunci = angka benar, mis. 1024; Data Tambahan = toleransi, mis. 0.01'],
            ['  menjodohkan   : Data Tambahan = kiri=kanan | kiri=kanan, mis. CPU=Otak komputer | RAM=Memori sementara'],
            ['  kategorisasi  : Data Tambahan = Kategori: item1, item2; Kategori: item3, mis. Perangkat Keras: Mouse, Monitor; Perangkat Lunak: Windows, Linux'],
            ['  mengurutkan   : Data Tambahan = langkah dipisah | dalam URUTAN BENAR, mis. Menulis kode | Menyimpan file | Menjalankan program'],
            [''],
            ['Kolom Skor: bobot soal (angka, bawaan 1). Kolom Kategori: nama kategori (dibuat otomatis bila belum ada).'],
            ['Kolom Kesukaran: mudah / sedang / sukar (boleh kosong). Kolom Tag: dipisah koma (boleh kosong).'],
        ];
        $row = 1;
        foreach ($lines as $line) {
            $guide->setCellValue('A'.$row, $line[0]);
            if ($row === 1) {
                $guide->getStyle('A'.$row)->getFont()->setBold(true)->setSize(13);
            }
            $row++;
        }
        $guide->getColumnDimension('A')->setWidth(120);

        return $spreadsheet;
    }

    /**
     * Simpan template ke berkas sementara dan kembalikan path-nya.
     */
    public function saveToTemp(): string
    {
        $path = sys_get_temp_dir().'/template-impor-bank-soal.xlsx';
        (new Xlsx($this->build()))->save($path);

        return $path;
    }
}
