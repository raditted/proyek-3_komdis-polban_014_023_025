<?php

namespace App\Http\Controllers\Kasus;

use App\Enums\StatusKasus;
use App\Enums\TingkatPelanggaran;
use App\Http\Controllers\Controller;
use App\Models\AnggotaKomdis;
use App\Models\Jurusan;
use App\Models\Laporan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KasusIndexController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->trim()->toString();
        $jurusanFilter = $request->integer('jurusan_id');
        $tingkatFilter = $request->string('tingkat')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $laporanList = Laporan::query()
            ->with([
                'terlapor:id,jurusan_id,nim,nama',
                'jurusan:id,kode,nama',
                'kriteriaDugaan:id,kode,nama_pelanggaran,tingkat,pasal',
                'pjKomdis:id,user_id,jabatan,jurusan_id',
                'pjKomdis.user:id,name',
            ])
            ->when(
                $statusFilter !== '' && StatusKasus::tryFrom($statusFilter) instanceof StatusKasus,
                fn (Builder $builder): Builder => $builder->where('status', $statusFilter),
            )
            ->when(
                $jurusanFilter > 0,
                fn (Builder $builder): Builder => $builder->forJurusan($jurusanFilter),
            )
            ->when(
                $tingkatFilter !== '' && TingkatPelanggaran::tryFrom($tingkatFilter) instanceof TingkatPelanggaran,
                fn (Builder $builder): Builder => $builder->whereHas(
                    'kriteriaDugaan',
                    fn (Builder $kriteriaQuery): Builder => $kriteriaQuery->where('tingkat', $tingkatFilter),
                ),
            )
            ->when(
                $search !== '',
                function (Builder $builder) use ($search): Builder {
                    $keyword = '%'.mb_strtolower($search).'%';

                    return $builder->where(function (Builder $nested) use ($keyword): void {
                        $nested->whereRaw('LOWER(nomor_laporan) LIKE ?', [$keyword])
                            ->orWhereHas('terlapor', function (Builder $terlaporQuery) use ($keyword): void {
                                $terlaporQuery->whereRaw('LOWER(nama) LIKE ?', [$keyword])
                                    ->orWhereRaw("LOWER(COALESCE(nim, '')) LIKE ?", [$keyword]);
                            })
                            ->orWhereHas('kriteriaDugaan', function (Builder $kriteriaQuery) use ($keyword): void {
                                $kriteriaQuery->whereRaw('LOWER(nama_pelanggaran) LIKE ?', [$keyword])
                                    ->orWhereRaw('LOWER(kode) LIKE ?', [$keyword]);
                            });
                    });
                },
            )
            ->latest('id')
            ->get();

        $rawCounts = Laporan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusSummary = array_map(
            static fn (StatusKasus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($rawCounts[$status->value] ?? 0),
            ],
            StatusKasus::cases(),
        );

        $anggotaKomdis = AnggotaKomdis::query()
            ->with(['user:id,name', 'jurusan:id,kode,nama'])
            ->orderByDesc('is_penanggung_jawab')
            ->orderBy('id')
            ->get();

        return Inertia::render('kasus/Index', [
            'laporan' => $laporanList,
            'statusSummary' => $statusSummary,
            'jurusanList' => Jurusan::query()->orderBy('kode')->get(['id', 'kode', 'nama']),
            'anggotaKomdis' => $anggotaKomdis,
            'filters' => [
                'status' => $statusFilter,
                'jurusan_id' => $jurusanFilter > 0 ? $jurusanFilter : null,
                'tingkat' => $tingkatFilter,
                'search' => $search,
            ],
            'statusOptions' => array_map(
                static fn (StatusKasus $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                StatusKasus::cases(),
            ),
            'tingkatOptions' => array_map(
                static fn (TingkatPelanggaran $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                TingkatPelanggaran::cases(),
            ),
        ]);
    }
}
