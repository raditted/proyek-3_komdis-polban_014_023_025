<?php

namespace App\Http\Requests\Kasus;

use App\Enums\LuasDampak;
use App\Enums\RoleUser;
use App\Enums\StatusKriteria;
use App\Enums\TingkatPelanggaran;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitRecommendationRequest extends FormRequest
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
            'kriteria_ditetapkan_id' => [
                'required',
                'integer',
                Rule::exists('kriteria_pelanggaran', 'id')
                    ->where('status', StatusKriteria::AKTIF->value),
            ],
            'luas_dampak' => ['required', Rule::enum(LuasDampak::class)],
            'tingkat_ditetapkan' => ['required', Rule::enum(TingkatPelanggaran::class)],
            'dasar_penetapan' => ['required', 'string', 'min:10', 'max:3000'],
            'rekomendasi_sanksi' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kriteria_ditetapkan_id.required' => 'Kriteria pelanggaran yang ditetapkan wajib dipilih.',
            'kriteria_ditetapkan_id.exists' => 'Kriteria pelanggaran harus berstatus aktif.',
            'luas_dampak.required' => 'Luas dampak pelanggaran wajib dipilih.',
            'tingkat_ditetapkan.required' => 'Tingkat pelanggaran wajib ditetapkan.',
            'dasar_penetapan.required' => 'Dasar penetapan rekomendasi wajib diisi.',
            'dasar_penetapan.min' => 'Dasar penetapan minimal 10 karakter.',
            'rekomendasi_sanksi.required' => 'Rekomendasi sanksi terberat wajib diisi.',
            'rekomendasi_sanksi.min' => 'Rekomendasi sanksi minimal 10 karakter.',
        ];
    }
}
