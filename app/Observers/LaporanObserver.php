<?php

namespace App\Observers;

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\RiwayatStatus;
use Illuminate\Support\Facades\Auth;

class LaporanObserver
{
    public function created(Laporan $laporan): void
    {
        $actorId = $laporan->pendingActorId() ?? $this->resolveAuthId();

        RiwayatStatus::create([
            'laporan_id' => $laporan->id,
            'pelaku_id' => $actorId,
            'status_lama' => null,
            'status_baru' => $laporan->status,
            'catatan' => $laporan->pendingTransitionNote() ?? 'Laporan diajukan.',
            'diubah_pada' => now(),
        ]);

        $laporan->clearPendingTransitionContext();
    }

    public function updated(Laporan $laporan): void
    {
        if (! $laporan->wasChanged('status')) {
            return;
        }

        $rawOldStatus = $laporan->getOriginal('status');
        $statusLama = match (true) {
            $rawOldStatus instanceof StatusKasus => $rawOldStatus,
            is_string($rawOldStatus) => StatusKasus::tryFrom($rawOldStatus),
            default => null,
        };

        $actorId = $laporan->pendingActorId() ?? $this->resolveAuthId();

        RiwayatStatus::create([
            'laporan_id' => $laporan->id,
            'pelaku_id' => $actorId,
            'status_lama' => $statusLama,
            'status_baru' => $laporan->status,
            'catatan' => $laporan->pendingTransitionNote(),
            'diubah_pada' => now(),
        ]);

        $laporan->clearPendingTransitionContext();
    }

    private function resolveAuthId(): ?int
    {
        $id = Auth::id();

        return is_int($id) ? $id : null;
    }
}
