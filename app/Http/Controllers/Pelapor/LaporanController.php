<?php

namespace App\Http\Controllers\Pelapor;

use App\Actions\Laporan\CreateLaporanAction;
use App\Enums\JenisBukti;
use App\Enums\StatusPelapor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pelapor\StoreLaporanRequest;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class LaporanController extends Controller
{
    public function create(Request $request): Response
    {
        $first = random_int(1, 9);
        $second = random_int(1, 9);
        $request->session()->put('pelapor_captcha_answer', $first + $second);

        return Inertia::render('pelapor/laporan/Create', [
            'jurusanList' => Jurusan::query()
                ->orderBy('nama')
                ->get(['id', 'kode', 'nama']),
            'kriteriaList' => KriteriaPelanggaran::query()
                ->active()
                ->orderBy('kategori_aturan')
                ->orderBy('kode')
                ->get([
                    'id',
                    'kode',
                    'kategori_aturan',
                    'nama_pelanggaran',
                    'tingkat',
                    'pasal',
                    'dokumen_sumber',
                ]),
            'statusPelaporOptions' => array_map(
                static fn (StatusPelapor $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                StatusPelapor::cases(),
            ),
            'jenisBuktiOptions' => array_map(
                static fn (JenisBukti $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                JenisBukti::cases(),
            ),
            'captchaQuestion' => sprintf('Berapa hasil %d + %d?', $first, $second),
        ]);
    }

    public function store(StoreLaporanRequest $request, CreateLaporanAction $action): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        /** @var array<int, array{jenis_bukti: string, file: UploadedFile}> $buktiItems */
        $buktiItems = [];
        $rawBukti = $request->input('bukti', []);

        if (is_array($rawBukti)) {
            foreach ($rawBukti as $index => $row) {
                $uploadedFile = $request->file("bukti.{$index}.file");

                if ($uploadedFile instanceof UploadedFile && is_array($row) && isset($row['jenis_bukti']) && is_string($row['jenis_bukti'])) {
                    $buktiItems[] = [
                        'jenis_bukti' => $row['jenis_bukti'],
                        'file' => $uploadedFile,
                    ];
                }
            }
        }

        $laporan = $action->handle($validated, $buktiItems);
        $request->session()->forget('pelapor_captcha_answer');

        return to_route('pelapor.laporan.submitted')
            ->with('submitted_laporan', [
                'nomor_laporan' => $laporan->nomor_laporan,
                'tahun_akademik' => $laporan->tahun_akademik,
                'status_label' => $laporan->status->label(),
                'dikirim_pada' => $laporan->created_at?->translatedFormat('d F Y, H:i'),
            ]);
    }

    public function submitted(Request $request): Response
    {
        $submitted = $request->session()->get('submitted_laporan');

        return Inertia::render('pelapor/laporan/Submitted', [
            'submittedLaporan' => is_array($submitted) ? $submitted : null,
        ]);
    }
}
