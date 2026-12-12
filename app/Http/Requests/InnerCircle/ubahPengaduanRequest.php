<?php

namespace App\Http\Requests\InnerCircle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Tindak lanjut pengaduan di dashboard: status tujuan, status yang dilihat admin, dan catatan untuk anggota. */
class ubahPengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $catatan = $this->input('catatan');
        $this->merge(['catatan' => is_string($catatan) ? trim($catatan) : null]);
    }

    public function rules(): array
    {
        $status = array_keys(config('inner_circle.pengaduan.status'));

        return [
            'status' => ['required', Rule::in($status)],
            'dari' => ['required', Rule::in($status)],
            'catatan' => ['nullable', 'string', 'max:' . (int) config('inner_circle.pengaduan.catatan_maks', 300)],
            // Poin kompensasi hanya dibaca saat status tujuan Selesai; status lain mengabaikannya.
            'beri_kompensasi' => ['exclude_unless:status,selesai', 'nullable', 'boolean'],
            'kompensasi' => ['exclude_unless:status,selesai', 'required_if:beri_kompensasi,1', 'nullable', 'integer', 'min:1', 'max:' . (int) config('inner_circle.poin.manual_maks', 10000)],
        ];
    }

    public function attributes(): array
    {
        return ['status' => 'Status', 'dari' => 'Status', 'catatan' => 'Catatan', 'kompensasi' => 'Jumlah poin kompensasi'];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'in' => ':attribute tidak dikenal.',
            'catatan.max' => 'Catatan terlalu panjang (maksimal :max karakter).',
            'kompensasi.required_if' => 'Isi jumlah poin kompensasi, atau hilangkan centang kompensasi.',
            'kompensasi.integer' => 'Jumlah poin kompensasi harus berupa angka.',
            'kompensasi.min' => 'Jumlah poin kompensasi minimal :min.',
            'kompensasi.max' => 'Jumlah poin kompensasi maksimal :max per pengaduan.',
        ];
    }
}