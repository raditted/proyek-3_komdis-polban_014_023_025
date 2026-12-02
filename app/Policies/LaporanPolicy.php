<?php

namespace App\Policies;

use App\Enums\RoleUser;
use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function view(User $user, Laporan $laporan): bool
    {
        return match ($user->role) {
            RoleUser::KOMDIS_PUSAT => true,
            RoleUser::DIREKTUR => in_array($laporan->status, [
                StatusKasus::MENUNGGU_KEPUTUSAN,
                StatusKasus::DIPUTUSKAN,
                StatusKasus::SELESAI,
            ], true),
        };
    }

    public function reject(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleUser::KOMDIS_PUSAT)
            && $laporan->status === StatusKasus::DIAJUKAN;
    }

    public function startInvestigation(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleUser::KOMDIS_PUSAT)
            && $laporan->status === StatusKasus::DIAJUKAN;
    }

    public function recordInvestigation(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleUser::KOMDIS_PUSAT)
            && $laporan->status === StatusKasus::DALAM_INVESTIGASI;
    }

    public function submitRecommendation(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleUser::KOMDIS_PUSAT)
            && $laporan->status === StatusKasus::DALAM_INVESTIGASI;
    }

    public function decide(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleUser::DIREKTUR)
            && $laporan->status === StatusKasus::MENUNGGU_KEPUTUSAN;
    }

    public function close(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleUser::KOMDIS_PUSAT)
            && $laporan->status === StatusKasus::DIPUTUSKAN;
    }
}
