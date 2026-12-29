<?php

use App\Actions\Report\BuildRekapDataAction;
use App\Enums\StatusKasus;
use App\Models\Jurusan;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

test('AC-25: tamu diarahkan ke halaman login pada seluruh endpoint report', function () {
    $this->seed(DatabaseSeeder::class);
    $laporan = Laporan::query()->where('status', StatusKasus::SELESAI)->firstOrFail();

    $this->get(route('report.rekap.index'))->assertRedirect(route('login'));
    $this->get(route('report.rekap.pdf'))->assertRedirect(route('login'));
    $this->get(route('report.rekap.excel'))->assertRedirect(route('login'));
    $this->get(route('report.kasus.pdf', $laporan))->assertRedirect(route('login'));
});

test('AC-24 & BR-01: rekap hanya menampilkan kasus diputuskan dan selesai tanpa data pelapor BR-04', function () {
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();

    foreach ([$komdis, $direktur] as $actor) {
        $this->actingAs($actor)
            ->get(route('report.rekap.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('report/Rekap')
                ->has('rows', 2)
                ->where('totals.total', 2)
                ->where('totals.ringan', 0)
                ->where('totals.sedang', 1)
                ->where('totals.berat', 1)
                ->where('totals.diputuskan', 1)
                ->where('totals.selesai', 1)
                ->where('rows', function ($rows): bool {
                    $items = collect($rows);
                    $nomors = $items->pluck('nomor_laporan')->sort()->values()->all();

                    $hasNoPelaporKeys = $items->every(static fn (array $row): bool => ! array_key_exists('nama_pelapor', $row)
                        && ! array_key_exists('no_hp_pelapor', $row)
                        && ! array_key_exists('email_pelapor', $row));

                    $serialized = json_encode($items->all(), JSON_THROW_ON_ERROR);
                    $hasNoPelaporValues = ! str_contains($serialized, 'Dedi Kurniawan')
                        && ! str_contains($serialized, '081234567805')
                        && ! str_contains($serialized, 'Nadia Putri')
                        && ! str_contains($serialized, '081234567806')
                        && ! str_contains($serialized, 'nadia.putri@polban.ac.id');

                    return $nomors === ['KMD-2026-0005', 'KMD-2026-0006']
                        && $hasNoPelaporKeys
                        && $hasNoPelaporValues;
                }));
    }
});

test('AC-24: filter rekap berdasarkan jurusan, tingkat, status, dan tahun akademik berjalan akurat', function () {
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $jtk = Jurusan::query()->where('kode', 'JTK')->firstOrFail();

    $this->actingAs($komdis)
        ->get(route('report.rekap.index', ['jurusan_id' => $jtk->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows', 1)
            ->where('rows.0.nomor_laporan', 'KMD-2026-0006'));

    $this->actingAs($komdis)
        ->get(route('report.rekap.index', ['tingkat' => 'sedang']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows', 1)
            ->where('rows.0.nomor_laporan', 'KMD-2026-0005'));

    $this->actingAs($komdis)
        ->get(route('report.rekap.index', ['status' => StatusKasus::SELESAI->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows', 1)
            ->where('rows.0.nomor_laporan', 'KMD-2026-0006'));

    $this->actingAs($komdis)
        ->get(route('report.rekap.index', ['tahun_akademik' => '2020/2021']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows', 0)
            ->where('totals.total', 0));

    // Status non-rekap (diajukan) harus diabaikan agar BR-01 tidak bisa ditembus lewat query string.
    $this->actingAs($komdis)
        ->get(route('report.rekap.index', ['status' => StatusKasus::DIAJUKAN->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows', 2)
            ->where('filters.status', ''));
});

test('AC-24 & BR-04: ekspor PDF dan Excel RPT-01 valid serta bebas identitas pelapor', function () {
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();

    $pdfData = app(BuildRekapDataAction::class)->handle(Request::create('/report/rekap/pdf', 'GET'));
    $renderedHtml = view('pdf.rekap-kasus', $pdfData)->render();

    expect($renderedHtml)
        ->toContain('KMD-2026-0005')
        ->toContain('KMD-2026-0006')
        ->not->toContain('KMD-2026-0001')
        ->not->toContain('Dedi Kurniawan')
        ->not->toContain('081234567805')
        ->not->toContain('Nadia Putri')
        ->not->toContain('081234567806');

    $pdfResponse = $this->actingAs($komdis)->get(route('report.rekap.pdf'));
    $pdfResponse->assertOk();
    expect((string) $pdfResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and(str_starts_with($pdfResponse->getContent() ?: '', '%PDF-'))->toBeTrue();

    $excelResponse = $this->actingAs($komdis)->get(route('report.rekap.excel'));
    $excelResponse->assertOk();
    expect((string) $excelResponse->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $baseResponse = $excelResponse->baseResponse;
    expect($baseResponse)->toBeInstanceOf(BinaryFileResponse::class);
    /** @var BinaryFileResponse $baseResponse */
    $xlsxPath = $baseResponse->getFile()->getPathname();
    $xlsxBinary = file_get_contents($xlsxPath);

    expect($xlsxBinary)->not->toBeFalse()
        ->and(str_starts_with((string) $xlsxBinary, 'PK'))->toBeTrue();

    $zip = new ZipArchive;
    expect($zip->open($xlsxPath))->toBeTrue();
    $xmlContent = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (str_ends_with($name, '.xml')) {
            $xmlContent .= (string) $zip->getFromIndex($i);
        }
    }
    $zip->close();
    @unlink($xlsxPath);

    expect($xmlContent)
        ->toContain('KMD-2026-0005')
        ->toContain('KMD-2026-0006')
        ->not->toContain('KMD-2026-0001')
        ->not->toContain('Dedi Kurniawan')
        ->not->toContain('081234567805')
        ->not->toContain('Nadia Putri')
        ->not->toContain('081234567806');
});

test('RPT-02 & AC-25: otorisasi PDF detail kasus dan penyamaran identitas pelapor untuk direktur', function () {
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();

    $diajukan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();
    $ditolak = Laporan::query()->where('status', StatusKasus::DITOLAK)->firstOrFail();
    $investigasi = Laporan::query()->where('status', StatusKasus::DALAM_INVESTIGASI)->firstOrFail();
    $menunggu = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();
    $diputuskan = Laporan::query()->where('status', StatusKasus::DIPUTUSKAN)->firstOrFail();
    $selesai = Laporan::query()->where('status', StatusKasus::SELESAI)->firstOrFail();

    // Komdis Pusat dapat mengunduh PDF detail untuk semua status.
    foreach ([$diajukan, $selesai] as $kasus) {
        $res = $this->actingAs($komdis)->get(route('report.kasus.pdf', $kasus));
        $res->assertOk();
        expect((string) $res->headers->get('content-type'))->toContain('application/pdf')
            ->and(str_starts_with($res->getContent() ?: '', '%PDF-'))->toBeTrue();
    }

    // Direktur ditolak pada status yang tidak boleh dilihat.
    foreach ([$diajukan, $ditolak, $investigasi] as $kasus) {
        $this->actingAs($direktur)->get(route('report.kasus.pdf', $kasus))->assertForbidden();
    }

    // Direktur boleh mengunduh PDF detail pada status menunggu_keputusan, diputuskan, dan selesai.
    foreach ([$menunggu, $diputuskan, $selesai] as $kasus) {
        $res = $this->actingAs($direktur)->get(route('report.kasus.pdf', $kasus));
        $res->assertOk();
        expect((string) $res->headers->get('content-type'))->toContain('application/pdf')
            ->and(str_starts_with($res->getContent() ?: '', '%PDF-'))->toBeTrue();
    }

    // Blade detail kasus: showPelapor=false wajib menyembunyikan identitas & kontak pelapor.
    $selesai->load([
        'terlapor',
        'jurusan',
        'kriteriaDugaan',
        'pjKomdis.user',
        'bukti',
        'catatanInvestigasi.pencatat',
        'rekomendasiKeputusan.kriteriaDitetapkan',
        'rekomendasiKeputusan.direktur',
        'riwayatStatus.pelaku',
    ]);

    $htmlKomdis = view('pdf.detail-kasus', [
        'laporan' => $selesai,
        'showPelapor' => true,
    ])->render();

    $htmlDirektur = view('pdf.detail-kasus', [
        'laporan' => $selesai,
        'showPelapor' => false,
    ])->render();

    expect($htmlKomdis)
        ->toContain($selesai->nama_pelapor)
        ->toContain($selesai->no_hp_pelapor);

    expect($htmlDirektur)
        ->not->toContain($selesai->nama_pelapor)
        ->not->toContain($selesai->no_hp_pelapor)
        ->not->toContain((string) $selesai->email_pelapor);
});
