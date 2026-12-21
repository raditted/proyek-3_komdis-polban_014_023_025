<?php

namespace App\Actions\Public;

use App\Enums\KategoriAturan;
use App\Enums\TingkatPelanggaran;
use App\Models\KriteriaPelanggaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ExportRingkasanAturanPdfAction
{
    /**
     * Menghasilkan ringkasan PDF (format PDF 1.4 valid) dari kriteria aktif saja (BR-07, AC-23, AC-33).
     *
     * Template Blade siap-pakai untuk DomPDF juga tersedia di resources/views/pdf/ringkasan-aturan.blade.php
     * apabila paket barryvdh/laravel-dompdf sudah dipasang oleh Team Leader.
     *
     * @return array{content: string, filename: string}
     */
    public function handle(?string $kategori = null, ?string $tingkat = null): array
    {
        $kriteria = KriteriaPelanggaran::active()
            ->when(
                $kategori !== null && $kategori !== '' && KategoriAturan::tryFrom($kategori) instanceof KategoriAturan,
                fn (Builder $builder): Builder => $builder->where('kategori_aturan', $kategori),
            )
            ->when(
                $tingkat !== null && $tingkat !== '' && TingkatPelanggaran::tryFrom($tingkat) instanceof TingkatPelanggaran,
                fn (Builder $builder): Builder => $builder->where('tingkat', $tingkat),
            )
            ->orderBy('kategori_aturan')
            ->orderBy('kode')
            ->get();

        $lines = $this->buildLines($kriteria);
        $pdfContent = $this->renderPdfDocument($lines);

        return [
            'content' => $pdfContent,
            'filename' => 'ringkasan-aturan-komdis-polban.pdf',
        ];
    }

    /**
     * @param  Collection<int, KriteriaPelanggaran>  $kriteria
     * @return list<array{text: string, size: int, bold: bool, gap: int}>
     */
    private function buildLines(Collection $kriteria): array
    {
        $lines = [
            ['text' => 'RINGKASAN 4 PERATURAN RESMI & KRITERIA PELANGGARAN', 'size' => 14, 'bold' => true, 'gap' => 18],
            ['text' => 'Komisi Disiplin Politeknik Negeri Bandung (POLBAN)', 'size' => 11, 'bold' => false, 'gap' => 14],
            ['text' => 'Dicetak pada: '.now()->format('d/m/Y H:i').' | Sumber: Data Kriteria Aktif (BR-07)', 'size' => 9, 'bold' => false, 'gap' => 20],
            ['text' => 'PEMISAHAN KEWENANGAN SANKSI (PERATURAN AKADEMIK POLBAN 2025)', 'size' => 11, 'bold' => true, 'gap' => 15],
            ['text' => '- Sanksi a, b, c, d (Peringatan, pengurangan nilai, cabut cum laude, nilai 0):', 'size' => 9, 'bold' => true, 'gap' => 12],
            ['text' => '  Diputuskan langsung oleh Ketua Jurusan (Kajur) di luar sistem Komdis.', 'size' => 9, 'bold' => false, 'gap' => 13],
            ['text' => '- Sanksi e, f, g, h (Skorsing, DO, pembatalan ijazah, pencabutan beasiswa):', 'size' => 9, 'bold' => true, 'gap' => 12],
            ['text' => '  Diproses oleh Komdis Pusat (investigasi & rekomendasi) lalu diputuskan Direktur.', 'size' => 9, 'bold' => false, 'gap' => 18],
            ['text' => '4 PERATURAN RESMI POLBAN', 'size' => 11, 'bold' => true, 'gap' => 15],
            ['text' => '1. Peraturan Kedisiplinan Mahasiswa (2012) - Versi terbaru yang masih berlaku.', 'size' => 9, 'bold' => false, 'gap' => 13],
            ['text' => '2. Peraturan Akademik Polban (2025) - Memuat pemisahan sanksi a-d vs e-h.', 'size' => 9, 'bold' => false, 'gap' => 13],
            ['text' => '3. Peraturan Direktur / Kode Etik Mahasiswa (2023) - Standar etika kampus.', 'size' => 9, 'bold' => false, 'gap' => 13],
            ['text' => '4. Pedoman Perilaku Mahasiswa & Organisasi Kemahasiswaan (Ormawa).', 'size' => 9, 'bold' => false, 'gap' => 18],
            ['text' => 'HIGHLIGHT KRITERIA & PASAL BERSANKSI (AKTIF)', 'size' => 11, 'bold' => true, 'gap' => 16],
        ];

        if ($kriteria->isEmpty()) {
            $lines[] = ['text' => 'Belum ada kriteria aktif untuk filter yang dipilih.', 'size' => 9, 'bold' => false, 'gap' => 14];
        }

        foreach ($kriteria as $item) {
            $header = sprintf(
                '%s (v%d) - %s [%s | %s]',
                $item->kode,
                $item->versi,
                $item->nama_pelanggaran,
                $item->kategori_aturan->label(),
                $item->tingkat->label(),
            );

            foreach ($this->wrapText($header, 88) as $wrapped) {
                $lines[] = ['text' => $wrapped, 'size' => 10, 'bold' => true, 'gap' => 13];
            }

            foreach ($this->wrapText('Sumber: '.$item->dokumen_sumber.' | Pasal: '.$item->pasal, 96) as $wrapped) {
                $lines[] = ['text' => $wrapped, 'size' => 9, 'bold' => false, 'gap' => 12];
            }

            foreach ($this->wrapText('Sanksi Minimal: '.$item->sanksi_minimal, 96) as $wrapped) {
                $lines[] = ['text' => $wrapped, 'size' => 9, 'bold' => false, 'gap' => 12];
            }

            foreach ($this->wrapText('Sanksi Maksimal: '.$item->sanksi_maksimal, 96) as $wrapped) {
                $lines[] = ['text' => $wrapped, 'size' => 9, 'bold' => false, 'gap' => 12];
            }

            if ($item->tautan_resmi !== null && $item->tautan_resmi !== '') {
                $lines[] = ['text' => 'Tautan Resmi: '.$item->tautan_resmi, 'size' => 8, 'bold' => false, 'gap' => 11];
            }

            $lines[] = ['text' => '', 'size' => 8, 'bold' => false, 'gap' => 8];
        }

        $lines[] = ['text' => 'CATATAN BATASAN REGULASI & HAK MAHASISWA', 'size' => 10, 'bold' => true, 'gap' => 14];
        $lines[] = ['text' => '- Kasus kekerasan seksual ditangani oleh Satgas PPKS Polban.', 'size' => 9, 'bold' => false, 'gap' => 12];
        $lines[] = ['text' => '- Sanksi ketidakhadiran perkuliahan dikelola oleh program studi masing-masing.', 'size' => 9, 'bold' => false, 'gap' => 12];
        $lines[] = ['text' => '- Mahasiswa terlapor berhak atas pembelaan diri sebelum rekomendasi sanksi (BR-09).', 'size' => 9, 'bold' => false, 'gap' => 12];

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function wrapText(string $text, int $maxChars): array
    {
        $clean = $this->sanitizePdfText($text);

        return explode("\n", wordwrap($clean, $maxChars, "\n", true));
    }

    private function sanitizePdfText(string $text): string
    {
        $normalized = str_replace(
            ['–', '—', '•', '“', '”', '‘', '’'],
            ['-', '-', '-', '"', '"', "'", "'"],
            $text,
        );

        $ascii = preg_replace('/[^\x20-\x7E]/', '', $normalized) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    /**
     * Membangun dokumen PDF 1.4 multi-halaman standar A4 (595 x 842 pt).
     *
     * @param  list<array{text: string, size: int, bold: bool, gap: int}>  $lines
     */
    private function renderPdfDocument(array $lines): string
    {
        $pages = [];
        $currentStream = '';
        $y = 795;

        foreach ($lines as $line) {
            if ($y < 55) {
                $pages[] = $currentStream;
                $currentStream = '';
                $y = 795;
            }

            if ($line['text'] !== '') {
                $font = $line['bold'] ? '/F2' : '/F1';
                $currentStream .= sprintf(
                    "BT %s %d Tf 48 %d Td (%s) Tj ET\n",
                    $font,
                    $line['size'],
                    $y,
                    $line['text'],
                );
            }

            $y -= $line['gap'];
        }

        if ($currentStream !== '' || $pages === []) {
            $pages[] = $currentStream;
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageRefs = [];
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $nextId = 5;

        foreach ($pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = sprintf(
                "<< /Length %d >>\nstream\n%sendstream",
                strlen($stream),
                $stream,
            );
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $contentId,
            );
            $pageRefs[] = $pageId.' 0 R';
        }

        $objects[2] = sprintf(
            '<< /Type /Pages /Kids [%s] /Count %d >>',
            implode(' ', $pageRefs),
            count($pageRefs),
        );

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", $count);

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            $count,
            $xrefOffset,
        );

        return $pdf;
    }
}
