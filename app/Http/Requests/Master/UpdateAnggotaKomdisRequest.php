<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateAnggotaKomdisRequest extends BaseAnggotaKomdisRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
