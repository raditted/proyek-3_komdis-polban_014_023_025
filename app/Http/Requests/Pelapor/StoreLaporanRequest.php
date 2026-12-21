<?php

namespace App\Http\Requests\Pelapor;

use App\Enums\JenisBukti;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_pelapor' => ['required', 'string', 'max:255'],
            'no_hp_pelapor' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'email_pelapor' => ['nullable', 'email', 'max:255'],
            'status_pelapor' => ['required', Rule::enum(StatusPelapor::class)],
            'terlapor_nama' => ['required', 'string', 'max:255'],
            'terlapor_nim' => ['nullable', 'string', 'max:30'],
            'jurusan_id' => ['required', 'integer', 'exists:jurusan,id'],
            'kriteria_dugaan_id' => [
                'required',
                'integer',
                Rule::exists('kriteria_pelanggaran', 'id')
                    ->where('status', StatusKriteria::AKTIF->value),
            ],
            'tanggal_kejadian' => ['required', 'date', 'before_or_equal:today'],
            'uraian' => ['required', 'string', 'min:20', 'max:5000'],
            'penerbit_dokumen' => ['nullable', 'string', 'max:255'],
            'bukti' => ['required', 'array', 'min:1', 'max:5'],
            'bukti.*.jenis_bukti' => ['required', Rule::enum(JenisBukti::class)],
            'bukti.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'persetujuan_itikad_baik' => ['accepted'],
            'captcha_jawaban' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $expected = $this->session()->get('pelapor_captcha_answer');

                    if (! is_int($expected) || (int) $value !== $expected) {
                        $fail('Jawaban verifikasi anti-spam tidak sesuai. Silakan coba lagi.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_pelapor.required' => 'Nama pelapor wajib diisi.',
            'no_hp_pelapor.required' => 'Nomor HP aktif wajib diisi untuk tindak lanjut Komdis.',
            'no_hp_pelapor.regex' => 'Format nomor HP tidak valid.',
            'email_pelapor.email' => 'Format email tidak valid.',
            'status_pelapor.required' => 'Status pelapor wajib dipilih.',
            'terlapor_nama.required' => 'Nama mahasiswa terlapor wajib diisi.',
            'jurusan_id.required' => 'Jurusan terlapor wajib dipilih.',
            'kriteria_dugaan_id.required' => 'Dugaan pelanggaran wajib dipilih.',
            'kriteria_dugaan_id.exists' => 'Kriteria pelanggaran yang dipilih tidak aktif atau tidak ditemukan.',
            'tanggal_kejadian.required' => 'Tanggal kejadian wajib diisi.',
            'tanggal_kejadian.before_or_equal' => 'Tanggal kejadian tidak boleh melebihi hari ini.',
            'uraian.required' => 'Kronologi kejadian wajib diisi.',
            'uraian.min' => 'Kronologi kejadian minimal 20 karakter agar dapat ditindaklanjuti.',
            'bukti.required' => 'Minimal 1 berkas bukti pendukung wajib diunggah.',
            'bukti.min' => 'Minimal 1 berkas bukti pendukung wajib diunggah.',
            'bukti.max' => 'Maksimal 5 berkas bukti yang dapat diunggah sekaligus.',
            'bukti.*.jenis_bukti.required' => 'Jenis bukti wajib dipilih.',
            'bukti.*.file.required' => 'Berkas bukti wajib dipilih.',
            'bukti.*.file.max' => 'Ukuran setiap berkas bukti maksimal 10 MB.',
            'bukti.*.file.mimes' => 'Format berkas bukti harus PDF, JPG, JPEG, atau PNG.',
            'persetujuan_itikad_baik.accepted' => 'Anda harus menyetujui pernyataan itikad baik sebelum mengirim laporan.',
            'captcha_jawaban.required' => 'Jawaban verifikasi anti-spam wajib diisi.',
            'captcha_jawaban.integer' => 'Jawaban verifikasi anti-spam harus berupa angka.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $this->session()->forget('pelapor_captcha_answer');

        parent::failedValidation($validator);
    }
}
