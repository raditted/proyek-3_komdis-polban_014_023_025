<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Highlight Pelanggaran Tersering (Anonim) — Komdis POLBAN</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #0B4EA2;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            font-size: 16px;
            color: #0B4EA2;
        }
        .header p {
            margin: 0;
            font-size: 10px;
            color: #475569;
        }
        .notice {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 14px;
            font-size: 10px;
            color: #1e3a8a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f1f5f9;
            font-weight: bold;
            font-size: 10px;
            color: #0f172a;
        }
        .rank {
            font-weight: bold;
            color: #0B4EA2;
            text-align: center;
            width: 40px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            background: #e2e8f0;
            color: #0f172a;
        }
        .footer {
            margin-top: 18px;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Highlight Pelanggaran Disiplin Tersering (Anonim)</h1>
        <p>Komisi Disiplin Politeknik Negeri Bandung (POLBAN) • Dicetak pada {{ $generatedAt }}</p>
        <p>
            Filter:
            Tahun Akademik: <strong>{{ $filters['tahun_akademik'] !== '' ? $filters['tahun_akademik'] : 'Semua' }}</strong> |
            Kategori: <strong>{{ $filters['kategori_label'] }}</strong> |
            Tingkat: <strong>{{ $filters['tingkat_label'] }}</strong>
        </p>
    </div>

    <div class="notice">
        <strong>Prinsip Kerahasiaan (BR-04):</strong> Dokumen publik ini hanya memuat peringkat jenis pelanggaran tersering dari kasus berstatus <em>Diputuskan</em> dan <em>Selesai</em> (BR-01) beserta dasar pasal dan rentang sanksinya, tanpa identitas pelapor, tanpa identitas terlapor, dan tanpa asal jurusan.
    </div>

    @if (count($highlights) === 0)
        <p>Belum ada data pelanggaran berstatus Diputuskan/Selesai untuk filter yang dipilih.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="text-align: center;">No</th>
                    <th>Pelanggaran &amp; Kategori</th>
                    <th>Dasar Peraturan &amp; Pasal</th>
                    <th>Rentang Sanksi (Min – Maks)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($highlights as $item)
                    <tr>
                        <td class="rank">#{{ $item['peringkat'] }}</td>
                        <td>
                            <strong>[{{ $item['kode'] }}] {{ $item['nama_pelanggaran'] }}</strong><br>
                            <span class="badge">{{ $item['kategori_label'] }}</span>
                            <span class="badge">{{ $item['tingkat_label'] }}</span>
                        </td>
                        <td>
                            <strong>{{ $item['dokumen_sumber'] }}</strong><br>
                            {{ $item['pasal'] }}
                        </td>
                        <td>
                            <strong>Minimal:</strong> {{ $item['sanksi_minimal'] }}<br>
                            <strong>Maksimal:</strong> {{ $item['sanksi_maksimal'] }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Sistem Pelaporan dan Informasi Komisi Disiplin Polban — Dokumen Informasi Publik (RPT-03).
    </div>
</body>
</html>
