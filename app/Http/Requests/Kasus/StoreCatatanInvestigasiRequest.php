<?php

namespace App\Http\Requests\Kasus;

use App\Enums\JenisCatatanInvestigasi;
use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCatatanInvestigasiRequest extends FormRequest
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
            'jenis_catatan' => ['required', Rule::enum(JenisCatatanInvestigasi::class)],
            'isi_catatan' => ['required', 'string', 'min:10', 'max:5000'],
            'dihadiri' => [
                Rule::requiredIf(
                    fn (): bool => $this->input('jenis_catatan') === JenisCatatanInvestigasi::PEMANGGILAN_TERTULIS->value,
                ),
                'nullable',
                'boolean',
            ],
            'dicatat_pada' => ['nullable', 'date'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_catatan.required' => 'Jenis catatan investigasi wajib dipilih.',
            'isi_catatan.required' => 'Ringkasan hasil investigasi wajib diisi.',
            'isi_catatan.min' => 'Ringkasan catatan minimal 10 karakter.',
            'dihadiri.required' => 'Status kehadiran terlapor wajib dipilih untuk pemanggilan tertulis.',
            'lampiran.mimes' => 'Format lampiran harus PDF, JPG, JPEG, PNG, DOC, atau DOCX.',
            'lampiran.max' => 'Ukuran berkas lampiran maksimal 10 MB.',
        ];
    }
}
