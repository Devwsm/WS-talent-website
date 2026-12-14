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
    /** Nilai pilihan "Kota saya tidak ada di daftar" (sama dengan yang dipakai view dan JavaScript). */
    public const LAINNYA = '__lainnya';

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

        // Domisili dari kotak cari: kota/kabupaten dari daftar, atau "Kota saya tidak ada di daftar" + tulisan sendiri.
        // Pembuat tes dan klien lama masih boleh mengirim `domisili` langsung.
        $pilih = $rapi('domisili_pilih');
        $domisili = $this->has('domisili_pilih')
            ? ($pilih === self::LAINNYA ? $rapi('domisili_lain') : $pilih)
            : $rapi('domisili');

        // Kunci kotak cari hanya digabung bila memang dikirim. Kalau selalu digabung, has('domisili_pilih') jadi true
        // untuk semua permintaan dan `domisili` yang dikirim langsung lolos tanpa diperiksa.
        if ($this->has('domisili_pilih')) {
            $this->merge(['domisili_pilih' => $pilih, 'domisili_lain' => $rapi('domisili_lain')]);
        }

        $this->merge([
            'domisili' => $domisili,
            'no_wa' => $noWa === null ? null : DataDiriService::rapikanNoWa($noWa),
            'pekerjaan_jenis' => $rapi('pekerjaan_jenis'),
            'pekerjaan_detail' => $rapi('pekerjaan_detail'),
        ]);
    }

    public function rules(): array
    {
        // Dari kotak cari: galat tampil di kolom yang bersangkutan (pilihan atau tulisan sendiri), bukan dobel.
        $domisili = $this->has('domisili_pilih')
            ? [
                'domisili_pilih' => ['nullable', 'string', Rule::in([...config('kota_indonesia'), self::LAINNYA])],
                'domisili_lain' => ['nullable', 'required_if:domisili_pilih,' . self::LAINNYA, 'string', 'max:80', 'regex:' . self::POLA_TEKS],
            ]
            : ['domisili' => ['nullable', 'string', 'max:80', 'regex:' . self::POLA_TEKS]];

        return $domisili + [
            'no_wa' => ['nullable', 'string', 'regex:/^628\d{8,11}$/'],
            'pekerjaan_jenis' => ['nullable', 'required_with:pekerjaan_detail', Rule::in(array_keys(config('inner_circle.data_diri.kegiatan')))],
            'pekerjaan_detail' => ['nullable', 'required_with:pekerjaan_jenis', 'string', 'max:120', 'regex:' . self::POLA_TEKS],
        ];
    }

    /** Hasil akhir selalu berkunci `domisili` (nilai gabungan pilihan atau tulisan sendiri). */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        if ($this->has('domisili_pilih')) {
            unset($data['domisili_pilih'], $data['domisili_lain']);
            $data['domisili'] = $this->input('domisili');
        }

        return $key === null ? $data : data_get($data, $key, $default);
    }

    public function attributes(): array
    {
        return [
            'domisili' => 'Domisili',
            'domisili_pilih' => 'Domisili',
            'domisili_lain' => 'Domisili',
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
            'domisili_pilih.in' => 'Pilih kota atau kabupaten dari daftar. Kalau tidak ada, pilih "Kota saya tidak ada di daftar" lalu tulis sendiri.',
            'domisili_lain.required_if' => 'Tulis nama kota atau kabupaten tempat tinggalmu.',
            'domisili_lain.max' => 'Domisili maksimal :max karakter. Cukup tulis nama kota atau kabupaten, tidak perlu alamat lengkap.',
            'domisili_lain.regex' => 'Domisili hanya boleh berisi huruf, angka, spasi, dan tanda baca biasa. Tulis nama kota atau kabupaten tempat tinggalmu.',
            'no_wa.regex' => 'Nomor WhatsApp tidak valid. Tulis nomor HP Indonesia yang aktif di WhatsApp, contoh: 081234567890.',
            'pekerjaan_jenis.required_with' => 'Pilih dulu kegiatan utamamu: bekerja, kuliah, atau lainnya.',
            'pekerjaan_jenis.in' => 'Pilih salah satu kegiatan dari daftar.',
            'pekerjaan_detail.required_with' => 'Tulis detailnya: pekerjaan atau kampus dan jurusanmu.',
            'pekerjaan_detail.max' => 'Detail kegiatan maksimal :max karakter.',
            'pekerjaan_detail.regex' => 'Detail kegiatan hanya boleh berisi huruf, angka, spasi, dan tanda baca biasa.',
        ];
    }
}