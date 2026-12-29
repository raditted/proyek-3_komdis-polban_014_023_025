<?php

namespace App\Http\Requests\Kasus;

use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadSkRequest extends FormRequest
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
            'file_sk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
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
            'file_sk.required' => 'Berkas SK Direktur wajib dipilih.',
            'file_sk.mimes' => 'Berkas SK harus berformat PDF, JPG, JPEG, atau PNG.',
            'file_sk.max' => 'Ukuran berkas SK maksimal 10 MB.',
        ];
    }
}
