<?php

namespace App\Http\Requests\InnerCircle;

use Illuminate\Foundation\Http\FormRequest;

/** Check-in mandiri (tombol): kode acara dan posisi HP. Server yang menilai jarak dan akurasinya. */
class checkinMandiriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'acara' => ['required', 'string', 'max:20'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'akurasi' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'acara.required' => 'Pilih acara dulu untuk check-in.',
            'lat.*' => 'Lokasi HP belum terbaca. Izinkan akses lokasi lalu coba lagi.',
            'lng.*' => 'Lokasi HP belum terbaca. Izinkan akses lokasi lalu coba lagi.',
            'akurasi.*' => 'Lokasi HP belum terbaca. Izinkan akses lokasi lalu coba lagi.',
        ];
    }
}