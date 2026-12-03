<?php

namespace App\Http\Requests\Master;

use App\Enums\RoleUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreAnggotaKomdisRequest extends BaseAnggotaKomdisRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $createNewUser = $this->boolean('create_user');

        return [
            'create_user' => ['sometimes', 'boolean'],
            'user_id' => [
                Rule::requiredIf(! $createNewUser),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', RoleUser::KOMDIS_PUSAT->value),
                Rule::unique('anggota_komdis', 'user_id'),
            ],
            'name' => [Rule::requiredIf($createNewUser), 'nullable', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf($createNewUser),
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'nim_nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nim_nip')],
            'password' => [Rule::requiredIf($createNewUser), 'nullable', 'string', 'min:8'],
            ...$this->sharedRules(),
        ];
    }
}
