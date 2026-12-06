<?php

namespace App\Http\Controllers\Master;

use App\Actions\Master\ArchiveKriteriaAction;
use App\Actions\Master\CreateKriteriaAction;
use App\Actions\Master\UpdateKriteriaVersionAction;
use App\Enums\KategoriAturan;
use App\Enums\StatusKriteria;
use App\Enums\TingkatPelanggaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreKriteriaRequest;
use App\Http\Requests\Master\UpdateKriteriaRequest;
use App\Models\KriteriaPelanggaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KriteriaController extends Controller
{
    public function index(Request $request): Response
    {
        $kategori = $request->string('kategori')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $query = KriteriaPelanggaran::query()
            ->with('parent:id,kode,versi')
            ->when(
                $kategori !== '' && KategoriAturan::tryFrom($kategori) instanceof KategoriAturan,
                fn (Builder $builder): Builder => $builder->where('kategori_aturan', $kategori),
            )
            ->when(
                $status !== 'semua',
                function (Builder $builder) use ($status): Builder {
                    $statusEnum = StatusKriteria::tryFrom($status) ?? StatusKriteria::AKTIF;

                    return $builder->where('status', $statusEnum->value);
                },
            )
            ->when(
                $search !== '',
                function (Builder $builder) use ($search): Builder {
                    $keyword = '%'.mb_strtolower($search).'%';

                    return $builder->where(function (Builder $nested) use ($keyword): void {
                        $nested->whereRaw('LOWER(kode) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(nama_pelanggaran) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(pasal) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(dokumen_sumber) LIKE ?', [$keyword]);
                    });
                },
            )
            ->orderBy('kode')
            ->orderByDesc('versi');

        return Inertia::render('master/kriteria/Index', [
            'kriteria' => $query->get(),
            'filters' => [
                'kategori' => $kategori,
                'status' => $status !== '' ? $status : StatusKriteria::AKTIF->value,
                'search' => $search,
            ],
            'kategoriOptions' => array_map(
                static fn (KategoriAturan $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                KategoriAturan::cases(),
            ),
            'tingkatOptions' => array_map(
                static fn (TingkatPelanggaran $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                TingkatPelanggaran::cases(),
            ),
            'statusOptions' => array_map(
                static fn (StatusKriteria $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                StatusKriteria::cases(),
            ),
        ]);
    }

    public function store(StoreKriteriaRequest $request, CreateKriteriaAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('master.kriteria.index')
            ->with('success', 'Kriteria pelanggaran baru berhasil diterbitkan.');
    }

    public function update(
        UpdateKriteriaRequest $request,
        KriteriaPelanggaran $kriteria,
        UpdateKriteriaVersionAction $action,
    ): RedirectResponse {
        $action->handle($kriteria, $request->validated());

        return to_route('master.kriteria.index')
            ->with('success', 'Versi baru kriteria pelanggaran berhasil diterbitkan dan versi lama diarsipkan.');
    }

    public function archive(KriteriaPelanggaran $kriteria, ArchiveKriteriaAction $action): RedirectResponse
    {
        $action->handle($kriteria);

        return to_route('master.kriteria.index')
            ->with('success', 'Kriteria pelanggaran berhasil diarsipkan.');
    }
}
