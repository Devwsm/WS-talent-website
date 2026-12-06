<?php

namespace App\Http\Requests\InnerCircle;

use App\Models\ic_broadcast;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tambah atau ubah pengumuman di dashboard (route ubah membawa {id}). Panjang teks mengikuti kolom tabel
 * dan batas di form. `unggulan` dikirim sebagai kotak centang (ada atau tidak ada).
 */
class simpanPengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $teks = fn(string $kunci) => is_string($this->input($kunci)) ? trim($this->input($kunci)) : '';

        $this->merge([
            'tag' => $teks('tag'),
            'judul' => $teks('judul'),
            'isi' => $teks('isi'),
            'cta_label' => $teks('cta_label'),
            'cta_param' => match ($this->input('cta_tujuan')) {
                'acara' => $teks('cta_acara'),
                'tautan' => $teks('cta_tautan'),
                default => null,
            },
            'unggulan' => $this->boolean('unggulan'),
        ]);
    }

    /** Gagal validasi: kembali ke form yang sama (mode ubah tetap mode ubah), bukan ke form kosong. */
    protected function getRedirectUrl(): string
    {
        $id = $this->route('id');

        return route('ic.admin.pengumuman', $id ? ['ubah' => $id] : []) . '#form-pengumuman-bagian';
    }

    public function rules(): array
    {
        return [
            'tag' => ['nullable', 'string', 'max:40'],
            'terbit_pada' => ['required', 'date_format:Y-m-d'],
            'judul' => ['required', 'string', 'max:80'],
            'isi' => ['required', 'string', 'max:220'],
            'ikon' => ['required', Rule::in(array_keys(config('inner_circle.ikon_pilihan')))],
            'warna' => ['required', Rule::in(array_keys(config('inner_circle.warna_kartu')))],
            // Tombol opsional: tujuan `tanpa` = tanpa tombol, teks dan isian tujuan tidak diperlukan.
            'cta_tujuan' => ['required', Rule::in(array_keys(config('inner_circle.cta_pengumuman')))],
            'cta_label' => [Rule::requiredIf(fn() => $this->input('cta_tujuan') !== 'tanpa'), 'nullable', 'string', 'max:30'],
            'cta_param' => match ($this->input('cta_tujuan')) {
                'acara' => ['required', 'string', Rule::exists('ic_events', 'kode')],
                'tautan' => ['required', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                    if (ic_broadcast::alamatAman($value) === null) {
                        $fail('Link tombol harus diawali https:// atau http:// (atau / untuk halaman di situs ini) dan tanpa spasi.');
                    }
                }],
                default => ['nullable'],
            },
            'unggulan' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tag' => 'Kategori',
            'terbit_pada' => 'Tanggal terbit',
            'judul' => 'Judul',
            'isi' => 'Isi',
            'ikon' => 'Ikon',
            'warna' => 'Warna',
            'cta_label' => 'Teks tombol',
            'cta_tujuan' => 'Tujuan tombol',
            'cta_param' => 'Tujuan tombol',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'cta_param.required' => 'Pilih acara atau isi link untuk tujuan tombol.',
            'cta_param.exists' => 'Acara tujuan tombol tidak ditemukan.',
            'in' => ':attribute tidak dikenal.',
            'max' => ':attribute terlalu panjang (maksimal :max karakter).',
            'date_format' => ':attribute tidak valid.',
        ];
    }
}