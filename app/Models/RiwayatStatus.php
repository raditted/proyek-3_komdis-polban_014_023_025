<?php

namespace App\Models;

use App\Enums\StatusKasus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $laporan_id
 * @property int|null $pelaku_id
 * @property StatusKasus|null $status_lama
 * @property StatusKasus $status_baru
 * @property string|null $catatan
 * @property Carbon $diubah_pada
 */
#[Table('riwayat_status')]
#[WithoutTimestamps]
#[Fillable(['laporan_id', 'pelaku_id', 'status_lama', 'status_baru', 'catatan', 'diubah_pada'])]
class RiwayatStatus extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_lama' => StatusKasus::class,
            'status_baru' => StatusKasus::class,
            'diubah_pada' => 'datetime',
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
    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
