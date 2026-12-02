<?php

namespace App\Models;

use App\Enums\JenisAnggotaKomdis;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $jurusan_id
 * @property JenisAnggotaKomdis $jenis
 * @property string $jabatan
 * @property bool $is_penanggung_jawab
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('anggota_komdis')]
#[Fillable(['user_id', 'jurusan_id', 'jenis', 'jabatan', 'is_penanggung_jawab'])]
class AnggotaKomdis extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisAnggotaKomdis::class,
            'is_penanggung_jawab' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Jurusan, $this>
     */
    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    /**
     * @return HasMany<Laporan, $this>
     */
    public function laporanDitangani(): HasMany
    {
        return $this->hasMany(Laporan::class, 'pj_komdis_id');
    }
}
