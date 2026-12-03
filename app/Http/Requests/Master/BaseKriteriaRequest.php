<?php

namespace App\Http\Requests\Master;

use App\Enums\KategoriAturan;
use App\Enums\RoleUser;
use App\Enums\TingkatPelanggaran;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseKriteriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(RoleUser::KOMDIS_PUSAT);
    }

    /**
     * Aturan validasi bersama untuk pembuatan dan pembaruan versi kriteria (BR-07).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function sharedRules(): array
    {
        return [
            'kategori_aturan' => ['required', Rule::enum(KategoriAturan::class)],
            'nama_pelanggaran' => ['required', 'string', 'max:255'],
            'tingkat' => ['required', Rule::enum(TingkatPelanggaran::class)],
            'dokumen_sumber' => ['required', 'string', 'max:255'],
            'pasal' => ['required', 'string', 'max:100'],
            'tautan_resmi' => ['nullable', 'url', 'max:500'],
            'deskripsi' => ['required', 'string'],
            'sanksi_minimal' => ['required', 'string'],
            'sanksi_maksimal' => ['required', 'string'],
            'sanksi_acuan' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode kriteria wajib diisi.',
            'kode.unique' => 'Kode kriteria sudah terdaftar.',
            'kategori_aturan.required' => 'Kategori peraturan wajib dipilih.',
            'nama_pelanggaran.required' => 'Nama pelanggaran wajib diisi.',
            'tingkat.required' => 'Tingkat pelanggaran wajib dipilih.',
            'dokumen_sumber.required' => 'Dokumen sumber wajib diisi sesuai BR-07.',
            'pasal.required' => 'Dasar pasal wajib diisi sesuai BR-07.',
            'tautan_resmi.url' => 'Tautan resmi harus berupa URL yang valid.',
            'deskripsi.required' => 'Deskripsi pelanggaran wajib diisi.',
            'sanksi_minimal.required' => 'Sanksi minimal wajib diisi sesuai BR-07.',
            'sanksi_maksimal.required' => 'Sanksi maksimal wajib diisi sesuai BR-07.',
        ];
    }
}
