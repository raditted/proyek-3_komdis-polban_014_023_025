<?php

namespace App\Http\Requests\Direktur;

use App\Enums\RoleUser;
use App\Enums\StatusKeputusanDirektur;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideSanctionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole(RoleUser::DIREKTUR);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isApprovedOrModified = in_array($this->input('status_keputusan'), [
            StatusKeputusanDirektur::DISETUJUI->value,
            StatusKeputusanDirektur::DIUBAH->value,
        ], true);
        $isRejected = $this->input('status_keputusan') === StatusKeputusanDirektur::DITOLAK->value;

        return [
            'status_keputusan' => ['required', Rule::enum(StatusKeputusanDirektur::class)],
            'keputusan_sanksi' => [
                Rule::requiredIf($isApprovedOrModified),
                'nullable',
                'string',
                'min:5',
                'max:2000',
            ],
            'nomor_sk' => [
                Rule::requiredIf($isApprovedOrModified),
                'nullable',
                'string',
                'max:100',
            ],
            'tanggal_sk' => [
                Rule::requiredIf($isApprovedOrModified),
                'nullable',
                'date',
            ],
            'file_sk' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
            'catatan_direktur' => [
                Rule::requiredIf($isRejected),
                'nullable',
                'string',
                ...($isRejected ? ['min:5'] : []),
                'max:2000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_keputusan.required' => 'Pilih keputusan Direktur terlebih dahulu.',
            'keputusan_sanksi.required' => 'Keputusan sanksi final wajib diisi saat menyetujui atau mengubah rekomendasi.',
            'nomor_sk.required' => 'Nomor SK Direktur wajib diisi.',
            'tanggal_sk.required' => 'Tanggal SK Direktur wajib diisi.',
            'file_sk.mimes' => 'Berkas SK harus berformat PDF, JPG, JPEG, atau PNG.',
            'file_sk.max' => 'Ukuran berkas SK maksimal 10 MB.',
            'catatan_direktur.required' => 'Catatan Direktur wajib diisi saat menolak rekomendasi.',
            'catatan_direktur.min' => 'Catatan penolakan minimal 5 karakter.',
        ];
    }
}
