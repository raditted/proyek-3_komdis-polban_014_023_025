<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ringkasan 4 Peraturan Resmi &amp; Kriteria Pelanggaran - Komdis POLBAN</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10pt;
            color: #0f172a;
            line-height: 1.45;
        }
        h1 {
            font-size: 15pt;
            color: #0b4ea2;
            margin: 0 0 4px 0;
        }
        h2 {
            font-size: 11pt;
            color: #0b4ea2;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin: 16px 0 8px 0;
        }
        .meta {
            font-size: 8.5pt;
            color: #475569;
            margin-bottom: 14px;
        }
        .box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 10px;
            margin-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #e2e8f0;
        }
    </style>
</head>
<body>
    <h1>Ringkasan 4 Peraturan Resmi &amp; Kriteria Pelanggaran</h1>
    <div class="meta">
        Komisi Disiplin Politeknik Negeri Bandung (POLBAN) &bull;
        Dicetak pada {{ now()->format('d/m/Y H:i') }} &bull;
        Hanya menampilkan versi kriteria aktif (BR-07)
    </div>

    <h2>Pemisahan Kewenangan Sanksi (Peraturan Akademik Polban 2025)</h2>
    <div class="box">
        <strong>Sanksi a, b, c, d (Ketua Jurusan / Kajur):</strong> Peringatan lisan/tertulis, pengurangan nilai ujian, pencabutan predikat cum laude, dan nilai 0/tidak lulus ujian atau mata kuliah (ditangani langsung di luar sistem Komdis).<br>
        <strong>Sanksi e, f, g, h (Komdis Pusat &amp; Direktur):</strong> Skorsing, dikeluarkan/DO permanen, pembatalan ijazah, dan pencabutan beasiswa.
    </div>

    <h2>Daftar Kriteria Pelanggaran Aktif</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Kategori &amp; Tingkat</th>
                <th>Pelanggaran &amp; Dasar Pasal</th>
                <th>Rentang Sanksi (Min – Maks)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($kriteria as $item)
                <tr>
                    <td>{{ $item->kode }} (v{{ $item->versi }})</td>
                    <td>
                        {{ $item->kategori_aturan->label() }}<br>
                        <strong>{{ $item->tingkat->label() }}</strong>
                    </td>
                    <td>
                        <strong>{{ $item->nama_pelanggaran }}</strong><br>
                        {{ $item->dokumen_sumber }} ({{ $item->pasal }})
                    </td>
                    <td>
                        <strong>Min:</strong> {{ $item->sanksi_minimal }}<br>
                        <strong>Maks:</strong> {{ $item->sanksi_maksimal }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada kriteria aktif untuk filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>Catatan Batasan Regulasi &amp; Hak Mahasiswa</h2>
    <ul>
        <li>Kasus kekerasan seksual ditangani langsung oleh Satgas PPKS Polban.</li>
        <li>Sanksi ketidakhadiran perkuliahan dikelola oleh program studi masing-masing.</li>
        <li>Mahasiswa terlapor memiliki hak untuk menyampaikan pembelaan sebelum rekomendasi sanksi (BR-09).</li>
    </ul>
</body>
</html>
