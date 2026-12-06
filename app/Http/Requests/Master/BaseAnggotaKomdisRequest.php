<?php

namespace App\Http\Requests\Master;

use App\Enums\JenisAnggotaKomdis;
use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseAnggotaKomdisRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(RoleUser::KOMDIS_PUSAT);
    }

    /**
     * Aturan validasi bersama untuk data keanggotaan Komdis.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function sharedRules(): array
    {
        return [
            'jenis' => ['required', Rule::enum(JenisAnggotaKomdis::class)],
            'jurusan_id' => [
                'nullable',
                'integer',
                Rule::exists('jurusan', 'id'),
                Rule::requiredIf(fn (): bool => $this->input('jenis') === JenisAnggotaKomdis::JURUSAN->value),
            ],
            'jabatan' => ['required', 'string', 'max:255'],
            'is_penanggung_jawab' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.exists' => 'Akun pengguna tidak ditemukan.',
            'user_id.unique' => 'Akun pengguna tersebut sudah terdaftar sebagai anggota Komdis.',
            'jenis.required' => 'Jenis kedudukan anggota Komdis wajib dipilih.',
            'jurusan_id.required' => 'Jurusan wajib dipilih untuk perwakilan jurusan.',
            'jurusan_id.exists' => 'Jurusan yang dipilih tidak valid.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'name.required' => 'Nama lengkap akun baru wajib diisi.',
            'email.required' => 'Email akun baru wajib diisi.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'nim_nip.unique' => 'NIP/NIM tersebut sudah terdaftar.',
            'password.required' => 'Kata sandi akun baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
