<?php

namespace App\Enums;

enum StatusKasus: string
{
    case DIAJUKAN = 'diajukan';
    case DIVERIFIKASI = 'diverifikasi';
    case DITOLAK = 'ditolak';
    case DALAM_INVESTIGASI = 'dalam_investigasi';
    case MENUNGGU_KEPUTUSAN = 'menunggu_keputusan';
    case DIPUTUSKAN = 'diputuskan';
    case SELESAI = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::DIAJUKAN => 'Diajukan',
            self::DIVERIFIKASI => 'Diverifikasi',
            self::DITOLAK => 'Ditolak',
            self::DALAM_INVESTIGASI => 'Dalam Investigasi',
            self::MENUNGGU_KEPUTUSAN => 'Menunggu Keputusan',
            self::DIPUTUSKAN => 'Diputuskan',
            self::SELESAI => 'Selesai',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DIAJUKAN => [self::DIVERIFIKASI, self::DITOLAK],
            self::DIVERIFIKASI => [self::DALAM_INVESTIGASI],
            self::DITOLAK => [],
            self::DALAM_INVESTIGASI => [self::MENUNGGU_KEPUTUSAN],
            self::MENUNGGU_KEPUTUSAN => [self::DIPUTUSKAN, self::DALAM_INVESTIGASI],
            self::DIPUTUSKAN => [self::SELESAI],
            self::SELESAI => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * Status yang dihitung dalam rekap dan riwayat pelanggaran (BR-01).
     *
     * @return list<self>
     */
    public static function recapStatuses(): array
    {
        return [self::DIPUTUSKAN, self::SELESAI];
    }

    /**
     * @return list<string>
     */
    public static function recapValues(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::recapStatuses(),
        );
    }
}
