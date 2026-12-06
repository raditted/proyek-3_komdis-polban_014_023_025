<?php

namespace App\Http\Requests\Master;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateKriteriaRequest extends BaseKriteriaRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
