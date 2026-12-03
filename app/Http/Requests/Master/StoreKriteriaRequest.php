<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreKriteriaRequest extends BaseKriteriaRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('kriteria_pelanggaran', 'kode')],
            ...$this->sharedRules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode'))) {
            $this->merge([
                'kode' => mb_strtoupper(trim($this->input('kode'))),
            ]);
        }
    }
}
