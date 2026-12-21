<?php

namespace App\Http\Requests\Kasus;

use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RejectLaporanRequest extends FormRequest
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
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:2000'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
            'checklist_verifikasi' => ['nullable', 'array'],
            'checklist_verifikasi.*' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan_penolakan.required' => 'Alasan penolakan atau pengalihan ke Kajur wajib diisi sesuai BR-05.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ];
    }
}
