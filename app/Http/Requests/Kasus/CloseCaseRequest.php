<?php

namespace App\Http\Requests\Kasus;

use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloseCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(RoleUser::KOMDIS_PUSAT);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pelaksanaan_sanksi' => ['required', 'string', 'min:5', 'max:2000'],
            'sanksi_terlaksana_pada' => ['nullable', 'date'],
            'file_sk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pelaksanaan_sanksi.required' => 'Catatan pelaksanaan sanksi wajib diisi sebelum menutup kasus (BR-06).',
            'pelaksanaan_sanksi.min' => 'Catatan pelaksanaan sanksi minimal 5 karakter.',
            'file_sk.mimes' => 'Berkas SK harus berformat PDF, JPG, JPEG, atau PNG.',
            'file_sk.max' => 'Ukuran berkas SK maksimal 10 MB.',
        ];
    }
}
