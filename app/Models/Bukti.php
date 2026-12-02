<?php

namespace App\Models;

use App\Enums\JenisBukti;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $laporan_id
 * @property JenisBukti $jenis_bukti
 * @property string $file_path
 * @property string $nama_file
 * @property int $ukuran_byte
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('bukti')]
#[Fillable(['laporan_id', 'jenis_bukti', 'file_path', 'nama_file', 'ukuran_byte'])]
class Bukti extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_bukti' => JenisBukti::class,
            'ukuran_byte' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Laporan, $this>
     */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }
}
