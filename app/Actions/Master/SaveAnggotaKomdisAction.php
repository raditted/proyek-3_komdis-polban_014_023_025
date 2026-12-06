<?php

namespace App\Actions\Master;

use App\Enums\JenisAnggotaKomdis;
use App\Enums\RoleUser;
use App\Models\AnggotaKomdis;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SaveAnggotaKomdisAction
{
    /**
     * Menyimpan anggota Komdis baru (menghubungkan akun atau membuat akun Komdis Pusat baru).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): AnggotaKomdis
    {
        return DB::transaction(function () use ($data): AnggotaKomdis {
            $userId = isset($data['user_id']) && $data['user_id'] !== ''
                ? (int) $data['user_id']
                : $this->createKomdisUser($data)->id;

            return AnggotaKomdis::query()->create([
                'user_id' => $userId,
                'jurusan_id' => $this->resolveJurusanId($data),
                'jenis' => $data['jenis'],
                'jabatan' => $data['jabatan'],
                'is_penanggung_jawab' => (bool) ($data['is_penanggung_jawab'] ?? false),
            ]);
        });
    }

    /**
     * Memperbarui kedudukan, perwakilan jurusan, atau jabatan anggota Komdis.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(AnggotaKomdis $anggotaKomdis, array $data): AnggotaKomdis
    {
        $payload = [
            'jurusan_id' => $this->resolveJurusanId($data),
            'jenis' => $data['jenis'],
            'jabatan' => $data['jabatan'],
        ];

        if (array_key_exists('is_penanggung_jawab', $data)) {
            $payload['is_penanggung_jawab'] = (bool) $data['is_penanggung_jawab'];
        }

        $anggotaKomdis->update($payload);

        return $anggotaKomdis;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createKomdisUser(array $data): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'nim_nip' => isset($data['nim_nip']) && $data['nim_nip'] !== '' ? (string) $data['nim_nip'] : null,
            'password' => Hash::make((string) $data['password']),
            'role' => RoleUser::KOMDIS_PUSAT,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveJurusanId(array $data): ?int
    {
        if ($data['jenis'] === JenisAnggotaKomdis::PUSAT->value && ! isset($data['jurusan_id'])) {
            return null;
        }

        return isset($data['jurusan_id']) && $data['jurusan_id'] !== ''
            ? (int) $data['jurusan_id']
            : null;
    }
}
