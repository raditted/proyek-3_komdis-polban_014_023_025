<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('jurusan')]
#[Fillable(['kode', 'nama'])]
class Jurusan extends Model
{
    /**
     * @return HasMany<AnggotaKomdis, $this>
     */
    public function anggotaKomdis(): HasMany
    {
        return $this->hasMany(AnggotaKomdis::class);
    }

    /**
     * @return HasMany<Terlapor, $this>
     */
    public function terlapor(): HasMany
    {
        return $this->hasMany(Terlapor::class);
    }

    /**
     * @return HasMany<Laporan, $this>
     */
    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }
}
