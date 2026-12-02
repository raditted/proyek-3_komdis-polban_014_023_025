<?php

namespace App\Models;

use App\Enums\JenisCatatanInvestigasi;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $laporan_id
 * @property int $pencatat_id
 * @property JenisCatatanInvestigasi $jenis_catatan
 * @property string $isi_catatan
 * @property bool|null $dihadiri
 * @property string|null $lampiran_path
 * @property Carbon $dicatat_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('catatan_investigasi')]
#[Fillable([
    'laporan_id',
    'pencatat_id',
    'jenis_catatan',
    'isi_catatan',
    'dihadiri',
    'lampiran_path',
    'dicatat_pada',
])]
class CatatanInvestigasi extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_catatan' => JenisCatatanInvestigasi::class,
            'dihadiri' => 'boolean',
            'dicatat_pada' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pencatat_id');
    }
}
