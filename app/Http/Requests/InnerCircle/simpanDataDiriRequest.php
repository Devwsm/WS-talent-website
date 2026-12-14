<?php

namespace App\Http\Requests\InnerCircle;

use App\Services\InnerCircle\DataDiriService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Data diri tambahan di Profil. Semua isian boleh kosong (data dihapus). Pilihan kegiatan dan detailnya harus
 * diisi berpasangan. Nomor WhatsApp dirapikan ke bentuk 628xxxxxxxxx sebelum diperiksa.
 */
class simpanDataDiriRequest extends FormRequest
{
    /** Huruf, angka, spasi, dan tanda baca biasa (tanpa simbol HTML). */
    private const POLA_TEKS = "/^[\\p{L}\\p{N} .,'’()\\/&+_-]+$/u";

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rapi = function (string $kunci): ?string {
            $nilai = $this->input($kunci);
            $nilai = is_string($nilai) ? trim((string) preg_replace('/\s+/u', ' ', $nilai)) : '';

            return $nilai === '' ? null : $nilai;
        };

        $noWa = $rapi('no_wa');

        $this->merge([
            'domisili' => $rapi('domisili'),
            'no_wa' => $noWa === null ? null : DataDiriService::rapikanNoWa($noWa),
            'pekerjaan_jenis' => $rapi('pekerjaan_jenis'),
            'pekerjaan_detail' => $rapi('pekerjaan_detail'),
        ]);
    }

    public function rules(): array
    {
        return [
            'domisili' => ['nullable', 'string', 'max:80', 'regex:' . self::POLA_TEKS],
            'no_wa' => ['nullable', 'string', 'regex:/^628\d{8,11}$/'],
            'pekerjaan_jenis' => ['nullable', 'required_with:pekerjaan_detail', Rule::in(array_keys(config('inner_circle.data_diri.kegiatan')))],
            'pekerjaan_detail' => ['nullable', 'required_with:pekerjaan_jenis', 'string', 'max:120', 'regex:' . self::POLA_TEKS],
        ];
    }

    public function attributes(): array
    {
        return [
            'domisili' => 'Domisili',
            'no_wa' => 'Nomor WhatsApp',
            'pekerjaan_jenis' => 'Kegiatan utama',
            'pekerjaan_detail' => 'Detail kegiatan',
        ];
    }

    public function messages(): array
    {
        return [
            'domisili.max' => 'Domisili maksimal :max karakter. Cukup tulis nama kota atau kabupaten, tidak perlu alamat lengkap.',
            'domisili.regex' => 'Domisili hanya boleh berisi huruf, angka, spasi, dan tanda baca biasa. Tulis nama kota atau kabupaten tempat tinggalmu.',
            'no_wa.regex' => 'Nomor WhatsApp tidak valid. Tulis nomor HP Indonesia yang aktif di WhatsApp, contoh: 081234567890.',
            'pekerjaan_jenis.required_with' => 'Pilih dulu kegiatan utamamu: bekerja, kuliah, atau lainnya.',
            'pekerjaan_jenis.in' => 'Pilih salah satu kegiatan dari daftar.',
            'pekerjaan_detail.required_with' => 'Tulis detailnya: pekerjaan atau kampus dan jurusanmu.',
            'pekerjaan_detail.max' => 'Detail kegiatan maksimal :max karakter.',
            'pekerjaan_detail.regex' => 'Detail kegiatan hanya boleh berisi huruf, angka, spasi, dan tanda baca biasa.',
        ];
    }
}