<?php

namespace App\Http\Controllers\Master;

use App\Actions\Master\AssignPenanggungJawabAction;
use App\Actions\Master\SaveAnggotaKomdisAction;
use App\Enums\JenisAnggotaKomdis;
use App\Enums\RoleUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreAnggotaKomdisRequest;
use App\Http\Requests\Master\UpdateAnggotaKomdisRequest;
use App\Models\AnggotaKomdis;
use App\Models\Jurusan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnggotaKomdisController extends Controller
{
    public function index(Request $request): Response
    {
        $jurusanFilter = $request->integer('jurusan_id');
        $search = $request->string('search')->trim()->toString();

        $anggotaKomdis = AnggotaKomdis::query()
            ->with([
                'user:id,name,email,nim_nip,role',
                'jurusan:id,kode,nama',
            ])
            ->when(
                $jurusanFilter > 0,
                fn (Builder $builder): Builder => $builder->where('jurusan_id', $jurusanFilter),
            )
            ->when(
                $search !== '',
                function (Builder $builder) use ($search): Builder {
                    $keyword = '%'.mb_strtolower($search).'%';

                    return $builder->where(function (Builder $nested) use ($keyword): void {
                        $nested->whereRaw('LOWER(jabatan) LIKE ?', [$keyword])
                            ->orWhereHas('user', function (Builder $userQuery) use ($keyword): void {
                                $userQuery->whereRaw('LOWER(name) LIKE ?', [$keyword])
                                    ->orWhereRaw('LOWER(email) LIKE ?', [$keyword])
                                    ->orWhereRaw('LOWER(COALESCE(nim_nip, \'\')) LIKE ?', [$keyword]);
                            });
                    });
                },
            )
            ->orderByDesc('is_penanggung_jawab')
            ->orderBy('jenis')
            ->orderBy('id')
            ->get();

        $jurusanSummary = Jurusan::query()
            ->withCount([
                'anggotaKomdis as perwakilan_count',
                'anggotaKomdis as pj_count' => function (Builder $query): void {
                    $query->where('is_penanggung_jawab', true);
                },
            ])
            ->orderBy('kode')
            ->get();

        $availableUsers = User::query()
            ->where('role', RoleUser::KOMDIS_PUSAT->value)
            ->whereDoesntHave('anggotaKomdis')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'nim_nip']);

        return Inertia::render('master/anggota-komdis/Index', [
            'anggotaKomdis' => $anggotaKomdis,
            'jurusanSummary' => $jurusanSummary,
            'availableUsers' => $availableUsers,
            'filters' => [
                'jurusan_id' => $jurusanFilter > 0 ? $jurusanFilter : null,
                'search' => $search,
            ],
            'jenisOptions' => array_map(
                static fn (JenisAnggotaKomdis $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                JenisAnggotaKomdis::cases(),
            ),
        ]);
    }

    public function store(StoreAnggotaKomdisRequest $request, SaveAnggotaKomdisAction $action): RedirectResponse
    {
        $action->create($request->validated());

        return to_route('master.anggota-komdis.index')
            ->with('success', 'Anggota Komdis berhasil ditambahkan.');
    }

    public function update(
        UpdateAnggotaKomdisRequest $request,
        AnggotaKomdis $anggotaKomdis,
        SaveAnggotaKomdisAction $action,
    ): RedirectResponse {
        $action->update($anggotaKomdis, $request->validated());

        return to_route('master.anggota-komdis.index')
            ->with('success', 'Data anggota Komdis berhasil diperbarui.');
    }

    public function assignPenanggungJawab(
        Request $request,
        AnggotaKomdis $anggotaKomdis,
        AssignPenanggungJawabAction $action,
    ): RedirectResponse {
        $status = $request->has('is_penanggung_jawab')
            ? $request->boolean('is_penanggung_jawab')
            : true;

        $action->handle($anggotaKomdis, $status);

        $message = $status
            ? 'Anggota berhasil ditunjuk sebagai Penanggung Jawab.'
            : 'Status Penanggung Jawab anggota berhasil dicabut.';

        return to_route('master.anggota-komdis.index')
            ->with('success', $message);
    }
}
