<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Kasus {{ $laporan->nomor_laporan }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5pt;
            color: #0f172a;
            line-height: 1.45;
        }
        h1 {
            font-size: 14pt;
            color: #0b4ea2;
            margin: 0 0 3px 0;
        }
        h2 {
            font-size: 10.5pt;
            color: #0b4ea2;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
        }
        .meta {
            font-size: 8.5pt;
            color: #475569;
            margin-bottom: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 8px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #f1f5f9;
            width: 28%;
            font-weight: bold;
        }
        .box {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 10px;
            font-size: 8.5pt;
            white-space: pre-line;
        }
        .small {
            font-size: 8pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    <h1>Laporan Detail Kasus {{ $laporan->nomor_laporan }}</h1>
    <div class="meta">
        Komisi Disiplin Politeknik Negeri Bandung (POLBAN) &bull;
        Tahun Akademik {{ $laporan->tahun_akademik }} &bull;
        Status: <strong>{{ $laporan->status->label() }}</strong> &bull;
        Dicetak {{ now()->format('d/m/Y H:i') }}
    </div>

    <h2>1. Informasi Utama &amp; Terlapor</h2>
    <table>
        <tr>
            <th>Nomor Laporan</th>
            <td>{{ $laporan->nomor_laporan }}</td>
        </tr>
        <tr>
            <th>Nama / NIM Terlapor</th>
            <td>{{ $laporan->terlapor->nama ?? '-' }} ({{ $laporan->terlapor->nim ?? '-' }})</td>
        </tr>
        <tr>
            <th>Jurusan</th>
            <td>{{ $laporan->jurusan->kode ?? '-' }} — {{ $laporan->jurusan->nama ?? '-' }}</td>
        </tr>
        <tr>
            <th>Tanggal Kejadian</th>
            <td>{{ $laporan->tanggal_kejadian->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <th>Dugaan Pelanggaran</th>
            <td>
                {{ $laporan->kriteriaDugaan->kode ?? '-' }} — {{ $laporan->kriteriaDugaan->nama_pelanggaran ?? '-' }}
                <br><span class="small">{{ $laporan->kriteriaDugaan->dokumen_sumber ?? '-' }} ({{ $laporan->kriteriaDugaan->pasal ?? '-' }})</span>
            </td>
        </tr>
        <tr>
            <th>Penanggung Jawab</th>
            <td>{{ $laporan->pjKomdis?->user?->name ?? 'Belum ditunjuk' }}</td>
        </tr>
    </table>

    @if ($showPelapor)
        <h2>Identitas Pelapor (Rahasia — Khusus Komdis Pusat)</h2>
        <table>
            <tr>
                <th>Nama Pelapor</th>
                <td>{{ $laporan->nama_pelapor }} ({{ $laporan->status_pelapor->label() }})</td>
            </tr>
            <tr>
                <th>Nomor HP</th>
                <td>{{ $laporan->no_hp_pelapor }}</td>
            </tr>
            <tr>
                <th>Email</th>
                <td>{{ $laporan->email_pelapor ?? '-' }}</td>
            </tr>
        </table>
    @endif

    <h2>2. Kronologi / Uraian Kejadian</h2>
    <div class="box">{{ $laporan->uraian }}</div>

    <h2>3. Daftar Berkas Bukti ({{ $laporan->bukti->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th style="width:20%;">Jenis</th>
                <th style="width:60%;">Nama Berkas</th>
                <th style="width:20%;">Ukuran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan->bukti as $item)
                <tr>
                    <td>{{ $item->jenis_bukti->label() }}</td>
                    <td>{{ $item->nama_file }}</td>
                    <td>{{ number_format($item->ukuran_byte / 1024, 1) }} KB</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">Belum ada berkas bukti.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>4. Catatan Investigasi ({{ $laporan->catatanInvestigasi->count() }})</h2>
    <table>
        <thead>
            <tr>
                <th style="width:24%;">Jenis &amp; Waktu</th>
                <th style="width:20%;">Pencatat</th>
                <th style="width:56%;">Ringkasan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan->catatanInvestigasi as $catatan)
                <tr>
                    <td>
                        {{ $catatan->jenis_catatan->label() }}<br>
                        <span class="small">{{ $catatan->dicatat_pada->format('d/m/Y H:i') }}</span>
                    </td>
                    <td>{{ $catatan->pencatat->name ?? 'Komdis Pusat' }}</td>
                    <td>{{ $catatan->isi_catatan }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">Belum ada catatan investigasi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($laporan->rekomendasiKeputusan)
        @php $rekom = $laporan->rekomendasiKeputusan; @endphp
        <h2>5. Rekomendasi &amp; Keputusan Sanksi</h2>
        <table>
            <tr>
                <th>Tingkat &amp; Luas Dampak</th>
                <td>{{ $rekom->tingkat_ditetapkan->label() }} &bull; {{ $rekom->luas_dampak->label() }}</td>
            </tr>
            <tr>
                <th>Rekomendasi Komdis Pusat</th>
                <td>{{ $rekom->rekomendasi_sanksi }}</td>
            </tr>
            <tr>
                <th>Status Keputusan Direktur</th>
                <td>{{ $rekom->status_keputusan?->label() ?? 'Menunggu Keputusan' }}</td>
            </tr>
            <tr>
                <th>Keputusan Sanksi Final</th>
                <td>{{ $rekom->keputusan_sanksi ?? '-' }}</td>
            </tr>
            <tr>
                <th>Nomor &amp; Tanggal SK</th>
                <td>{{ $rekom->nomor_sk ?? '-' }} ({{ $rekom->tanggal_sk?->format('d/m/Y') ?? '-' }})</td>
            </tr>
            <tr>
                <th>Pelaksanaan Sanksi</th>
                <td>{{ $rekom->pelaksanaan_sanksi ?? '-' }}</td>
            </tr>
        </table>
    @endif

    <h2>6. Riwayat Status Kasus</h2>
    <table>
        <thead>
            <tr>
                <th style="width:20%;">Waktu</th>
                <th style="width:22%;">Status Baru</th>
                <th style="width:20%;">Pelaku</th>
                <th style="width:38%;">Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporan->riwayatStatus as $riwayat)
                <tr>
                    <td>{{ $riwayat->diubah_pada->format('d/m/Y H:i') }}</td>
                    <td>{{ $riwayat->status_baru->label() }}</td>
                    <td>{{ $riwayat->pelaku->name ?? 'Pelapor Publik' }}</td>
                    <td>{{ $riwayat->catatan ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
