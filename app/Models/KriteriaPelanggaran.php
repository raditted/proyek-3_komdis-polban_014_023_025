<?php

namespace App\Models;

use App\Enums\KategoriAturan;
use App\Enums\StatusKriteria;
use App\Enums\TingkatPelanggaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $kode
 * @property int $versi
 * @property int|null $parent_id
 * @property KategoriAturan $kategori_aturan
 * @property string $nama_pelanggaran
 * @property TingkatPelanggaran $tingkat
 * @property string $dokumen_sumber
 * @property string $pasal
 * @property string|null $tautan_resmi
 * @property string $deskripsi
 * @property string $sanksi_minimal
 * @property string $sanksi_maksimal
 * @property string|null $sanksi_acuan
 * @property StatusKriteria $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('kriteria_pelanggaran')]
#[Fillable([
    'kode',
    'versi',
    'parent_id',
    'kategori_aturan',
    'nama_pelanggaran',
    'tingkat',
    'dokumen_sumber',
    'pasal',
    'tautan_resmi',
    'deskripsi',
    'sanksi_minimal',
    'sanksi_maksimal',
    'sanksi_acuan',
    'status',
])]
class KriteriaPelanggaran extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'kategori_aturan' => KategoriAturan::class,
            'tingkat' => TingkatPelanggaran::class,
            'status' => StatusKriteria::class,
        ];
    }

    /**
     * @return BelongsTo<KriteriaPelanggaran, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<KriteriaPelanggaran, $this>
     */
    public function versiBerikutnya(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Laporan, $this>
     */
    public function laporanDugaan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'kriteria_dugaan_id');
    }

    /**
     * @return HasMany<RekomendasiKeputusan, $this>
     */
    public function rekomendasiDitetapkan(): HasMany
    {
        return $this->hasMany(RekomendasiKeputusan::class, 'kriteria_ditetapkan_id');
    }

    /**
     * Hanya kriteria aktif sesuai BR-07.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', StatusKriteria::AKTIF->value);
    }
}
