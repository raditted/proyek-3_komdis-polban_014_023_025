<?php

namespace App\Observers;

use App\Enums\RoleUser;
use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Notifications\StatusKasusChangedNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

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
        $catatan = $laporan->pendingTransitionNote();

        RiwayatStatus::create([
            'laporan_id' => $laporan->id,
            'pelaku_id' => $actorId,
            'status_lama' => $statusLama,
            'status_baru' => $laporan->status,
            'catatan' => $catatan,
            'diubah_pada' => now(),
        ]);

        $this->dispatchStatusNotifications($laporan, $statusLama);

        $laporan->clearPendingTransitionContext();
    }

    private function dispatchStatusNotifications(Laporan $laporan, ?StatusKasus $statusLama): void
    {
        $config = match (true) {
            $laporan->status === StatusKasus::MENUNGGU_KEPUTUSAN => [
                'role' => RoleUser::DIREKTUR,
                'judul' => "Rekomendasi Menunggu Keputusan: {$laporan->nomor_laporan}",
                'pesan' => 'Komdis Pusat telah mengirim rekomendasi sanksi yang menunggu keputusan Direktur.',
            ],
            $laporan->status === StatusKasus::DIPUTUSKAN => [
                'role' => RoleUser::KOMDIS_PUSAT,
                'judul' => "Keputusan Direktur Terbit: {$laporan->nomor_laporan}",
                'pesan' => 'Direktur telah menetapkan keputusan sanksi. Silakan pastikan SK terunggah dan catat pelaksanaan sanksi.',
            ],
            $statusLama === StatusKasus::MENUNGGU_KEPUTUSAN && $laporan->status === StatusKasus::DALAM_INVESTIGASI => [
                'role' => RoleUser::KOMDIS_PUSAT,
                'judul' => "Rekomendasi Ditolak Direktur: {$laporan->nomor_laporan}",
                'pesan' => 'Direktur menolak rekomendasi dan mengembalikan kasus ke tahap Dalam Investigasi untuk ditindaklanjuti ulang.',
            ],
            $laporan->status === StatusKasus::SELESAI => [
                'role' => RoleUser::DIREKTUR,
                'judul' => "Kasus Selesai Ditutup: {$laporan->nomor_laporan}",
                'pesan' => 'SK Direktur telah terunggah, pelaksanaan sanksi tercatat, dan kasus resmi ditutup.',
            ],
            default => null,
        };

        if ($config === null) {
            return;
        }

        $recipients = User::query()
            ->where('role', $config['role']->value)
            ->get();

        foreach ($recipients as $recipient) {
            Notifikasi::query()->create([
                'user_id' => $recipient->id,
                'laporan_id' => $laporan->id,
                'judul' => $config['judul'],
                'pesan' => $config['pesan'],
            ]);
        }

        if ($recipients->isNotEmpty()) {
            Notification::send(
                $recipients,
                new StatusKasusChangedNotification($laporan, $config['judul'], $config['pesan']),
            );
        }
    }

    private function resolveAuthId(): ?int
    {
        $id = Auth::id();

        return is_int($id) ? $id : null;
    }
}
