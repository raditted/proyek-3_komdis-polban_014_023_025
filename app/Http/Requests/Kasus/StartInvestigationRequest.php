<?php

namespace App\Http\Requests\Kasus;

use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartInvestigationRequest extends FormRequest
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
            'pj_komdis_id' => ['required', 'integer', Rule::exists('anggota_komdis', 'id')],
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
            'pj_komdis_id.required' => 'Penanggung jawab investigasi wajib dipilih.',
            'pj_komdis_id.exists' => 'Anggota Komdis penanggung jawab tidak valid.',
        ];
    }
}
