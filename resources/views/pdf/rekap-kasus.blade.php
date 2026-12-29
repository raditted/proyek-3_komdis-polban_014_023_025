<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Kasus Komdis POLBAN</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9pt;
            color: #0f172a;
            line-height: 1.4;
        }
        h1 {
            font-size: 14pt;
            color: #0b4ea2;
            margin: 0 0 4px 0;
        }
        .meta {
            font-size: 8pt;
            color: #475569;
            margin-bottom: 12px;
        }
        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 6px 8px;
            text-align: center;
            font-size: 8.5pt;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        table.data th,
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }
        table.data th {
            background: #e2e8f0;
            font-weight: bold;
        }
        .footer {
            margin-top: 14px;
            font-size: 7.5pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    <h1>Rekapitulasi Kasus Komisi Disiplin Politeknik Negeri Bandung</h1>
    <div class="meta">
        Dicetak pada {{ now()->format('d/m/Y H:i') }} &bull;
        Hanya memuat kasus berstatus <strong>Diputuskan</strong> dan <strong>Selesai</strong>
        @if ($filters['tahun_akademik'] !== '')
            &bull; TA {{ $filters['tahun_akademik'] }}
        @endif
        @if ($filters['tingkat'] !== '')
            &bull; Tingkat: {{ ucfirst($filters['tingkat']) }}
        @endif
        @if ($filters['status'] !== '')
            &bull; Status: {{ ucfirst($filters['status']) }}
        @endif
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total</strong><br>{{ $totals['total'] }}</td>
            <td><strong>Ringan</strong><br>{{ $totals['ringan'] }}</td>
            <td><strong>Sedang</strong><br>{{ $totals['sedang'] }}</td>
            <td><strong>Berat</strong><br>{{ $totals['berat'] }}</td>
            <td><strong>Diputuskan</strong><br>{{ $totals['diputuskan'] }}</td>
            <td><strong>Selesai</strong><br>{{ $totals['selesai'] }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No. Laporan</th>
                <th>TA</th>
                <th>Status</th>
                <th>Jurusan</th>
                <th>Terlapor</th>
                <th>Pelanggaran &amp; Pasal</th>
                <th>Tingkat</th>
                <th>Sanksi Final</th>
                <th>No. SK</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['nomor_laporan'] }}</td>
                    <td>{{ $row['tahun_akademik'] }}</td>
                    <td>{{ $row['status_label'] }}</td>
                    <td>{{ $row['jurusan_kode'] }}</td>
                    <td>
                        {{ $row['terlapor_nama'] }}<br>
                        <span style="color:#475569;">{{ $row['terlapor_nim'] }}</span>
                    </td>
                    <td>
                        <strong>{{ $row['kriteria_kode'] }}</strong> — {{ $row['nama_pelanggaran'] }}<br>
                        <span style="color:#475569;">{{ $row['pasal'] }}</span>
                    </td>
                    <td>{{ $row['tingkat_label'] }}</td>
                    <td>{{ $row['keputusan_sanksi'] }}</td>
                    <td>
                        {{ $row['nomor_sk'] }}<br>
                        <span style="color:#475569;">{{ $row['tanggal_sk'] }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center;color:#64748b;padding:14px;">
                        Tidak ada kasus Diputuskan atau Selesai untuk filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen internal Komisi Disiplin POLBAN. Identitas dan nomor HP pelapor tidak disertakan dalam laporan rekap ini.
    </div>
</body>
</html>
