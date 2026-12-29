<?php

namespace App\Exports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

class RekapKasusExport
{
    /**
     * Menghasilkan berkas XLSX sementara dari baris rekap kasus (RPT-01).
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function createTempFile(array $rows): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'komdis_rekap_');

        if ($tempBase === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $filePath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $writer = new Writer;
        $writer->openToFile($filePath);

        $writer->addRow(Row::fromValues([
            'Nomor Laporan',
            'Tahun Akademik',
            'Status',
            'Tanggal Kejadian',
            'Jurusan',
            'Nama Terlapor',
            'NIM Terlapor',
            'Kode Kriteria',
            'Jenis Pelanggaran',
            'Kategori',
            'Pasal',
            'Tingkat',
            'Luas Dampak',
            'Keputusan Sanksi',
            'Nomor SK',
            'Tanggal SK',
            'Pelaksanaan Sanksi',
        ], detectFormulas: false));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues([
                (string) ($row['nomor_laporan'] ?? ''),
                (string) ($row['tahun_akademik'] ?? ''),
                (string) ($row['status_label'] ?? ''),
                (string) ($row['tanggal_kejadian'] ?? ''),
                (string) ($row['jurusan_kode'] ?? ''),
                (string) ($row['terlapor_nama'] ?? ''),
                (string) ($row['terlapor_nim'] ?? ''),
                (string) ($row['kriteria_kode'] ?? ''),
                (string) ($row['nama_pelanggaran'] ?? ''),
                (string) ($row['kategori_label'] ?? ''),
                (string) ($row['pasal'] ?? ''),
                (string) ($row['tingkat_label'] ?? ''),
                (string) ($row['luas_dampak_label'] ?? ''),
                (string) ($row['keputusan_sanksi'] ?? ''),
                (string) ($row['nomor_sk'] ?? ''),
                (string) ($row['tanggal_sk'] ?? ''),
                (string) ($row['pelaksanaan_sanksi'] ?? ''),
            ], detectFormulas: false));
        }

        $writer->close();

        return $filePath;
    }
}
