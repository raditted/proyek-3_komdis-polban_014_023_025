<?php

namespace App\Models;

use App\Enums\StatusKasus;
use App\Enums\StatusPelapor;
use App\Observers\LaporanObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * @property int $id
 * @property string $nomor_laporan
 * @property string $tahun_akademik
 * @property string $nama_pelapor
 * @property string $no_hp_pelapor
 * @property string|null $email_pelapor
 * @property StatusPelapor $status_pelapor
 * @property int $terlapor_id
 * @property int $jurusan_id
 * @property int $kriteria_dugaan_id
 * @property int|null $pj_komdis_id
 * @property string $uraian
 * @property Carbon $tanggal_kejadian
 * @property string|null $penerbit_dokumen
 * @property bool $persetujuan_itikad_baik
 * @property StatusKasus $status
 * @property array<string, mixed>|null $checklist_verifikasi
 * @property string|null $catatan_verifikasi
 * @property string|null $alasan_penolakan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[ObservedBy([LaporanObserver::class])]
#[Table('laporan')]
#[Fillable([
    'nomor_laporan',
    'tahun_akademik',
    'nama_pelapor',
    'no_hp_pelapor',
    'email_pelapor',
    'status_pelapor',
    'terlapor_id',
    'jurusan_id',
    'kriteria_dugaan_id',
    'pj_komdis_id',
    'uraian',
    'tanggal_kejadian',
    'penerbit_dokumen',
    'persetujuan_itikad_baik',
    'status',
    'checklist_verifikasi',
    'catatan_verifikasi',
    'alasan_penolakan',
])]
class Laporan extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'diajukan',
        'status_pelapor' => 'mahasiswa',
        'persetujuan_itikad_baik' => true,
    ];

    private ?int $pendingActorId = null;

    private ?string $pendingTransitionNote = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_pelapor' => StatusPelapor::class,
            'tanggal_kejadian' => 'date',
            'persetujuan_itikad_baik' => 'boolean',
            'status' => StatusKasus::class,
            'checklist_verifikasi' => 'array',
        ];
    }

    public function transitionTo(StatusKasus $next, User $actor, ?string $catatan = null): bool
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new InvalidArgumentException(
                sprintf('Transisi status tidak valid dari [%s] ke [%s].', $this->status->value, $next->value),
            );
        }

        $this->pendingActorId = $actor->id;
        $this->pendingTransitionNote = $catatan;
        $this->status = $next;

        return $this->save();
    }

    public function pendingActorId(): ?int
    {
        return $this->pendingActorId;
    }

    public function pendingTransitionNote(): ?string
    {
        return $this->pendingTransitionNote;
    }

    public function clearPendingTransitionContext(): void
    {
        $this->pendingActorId = null;
        $this->pendingTransitionNote = null;
    }

    /**
     * @return BelongsTo<Terlapor, $this>
     */
    public function terlapor(): BelongsTo
    {
        return $this->belongsTo(Terlapor::class);
    }

    /**
     * @return BelongsTo<Jurusan, $this>
     */
    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    /**
     * @return BelongsTo<KriteriaPelanggaran, $this>
     */
    public function kriteriaDugaan(): BelongsTo
    {
        return $this->belongsTo(KriteriaPelanggaran::class, 'kriteria_dugaan_id');
    }

    /**
     * @return BelongsTo<AnggotaKomdis, $this>
     */
    public function pjKomdis(): BelongsTo
    {
        return $this->belongsTo(AnggotaKomdis::class, 'pj_komdis_id');
    }

    /**
     * @return HasMany<Bukti, $this>
     */
    public function bukti(): HasMany
    {
        return $this->hasMany(Bukti::class);
    }

    /**
     * @return HasMany<CatatanInvestigasi, $this>
     */
    public function catatanInvestigasi(): HasMany
    {
        return $this->hasMany(CatatanInvestigasi::class);
    }

    /**
     * @return HasOne<RekomendasiKeputusan, $this>
     */
    public function rekomendasiKeputusan(): HasOne
    {
        return $this->hasOne(RekomendasiKeputusan::class);
    }

    /**
     * @return HasMany<RiwayatStatus, $this>
     */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->orderBy('diubah_pada');
    }

    /**
     * @return HasMany<Notifikasi, $this>
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    /**
     * Hanya kasus berstatus Diputuskan atau Selesai (BR-01).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCountedInRecap(Builder $query): Builder
    {
        return $query->whereIn('status', StatusKasus::recapValues());
    }

    /**
     * Filter opsional berdasarkan jurusan terlapor (DEV-06 / DEV-12).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForJurusan(Builder $query, int $jurusanId): Builder
    {
        return $query->where('jurusan_id', $jurusanId);
    }
}
