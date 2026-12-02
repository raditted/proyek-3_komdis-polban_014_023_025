<?php

namespace App\Models;

use App\Enums\LuasDampak;
use App\Enums\StatusKeputusanDirektur;
use App\Enums\TingkatPelanggaran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $laporan_id
 * @property int $kriteria_ditetapkan_id
 * @property TingkatPelanggaran $tingkat_ditetapkan
 * @property LuasDampak $luas_dampak
 * @property string|null $dasar_penetapan
 * @property string $rekomendasi_sanksi
 * @property int|null $direktur_id
 * @property StatusKeputusanDirektur|null $status_keputusan
 * @property string|null $keputusan_sanksi
 * @property string|null $catatan_direktur
 * @property Carbon|null $diputuskan_pada
 * @property string|null $nomor_sk
 * @property Carbon|null $tanggal_sk
 * @property string|null $file_sk_path
 * @property string|null $pelaksanaan_sanksi
 * @property Carbon|null $sanksi_terlaksana_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('rekomendasi_keputusan')]
#[Fillable([
    'laporan_id',
    'kriteria_ditetapkan_id',
    'tingkat_ditetapkan',
    'luas_dampak',
    'dasar_penetapan',
    'rekomendasi_sanksi',
    'direktur_id',
    'status_keputusan',
    'keputusan_sanksi',
    'catatan_direktur',
    'diputuskan_pada',
    'nomor_sk',
    'tanggal_sk',
    'file_sk_path',
    'pelaksanaan_sanksi',
    'sanksi_terlaksana_pada',
])]
class RekomendasiKeputusan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tingkat_ditetapkan' => TingkatPelanggaran::class,
            'luas_dampak' => LuasDampak::class,
            'status_keputusan' => StatusKeputusanDirektur::class,
            'diputuskan_pada' => 'datetime',
            'tanggal_sk' => 'date',
            'sanksi_terlaksana_pada' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Laporan, $this>
     */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    /**
     * @return BelongsTo<KriteriaPelanggaran, $this>
     */
    public function kriteriaDitetapkan(): BelongsTo
    {
        return $this->belongsTo(KriteriaPelanggaran::class, 'kriteria_ditetapkan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function direktur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direktur_id');
    }
}
