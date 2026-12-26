<?php

namespace App\Http\Requests\InnerCircle;

use Illuminate\Validation\Rule;

/** Aturan poin dan alasan sama dengan tambah poin satu anggota, ditambah daftar anggotanya. */
class poinMassalRequest extends poinManualRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'token' => ['required', 'uuid'],
            'anggota' => ['required', 'array', 'max:' . (int) config('inner_circle.poin.massal_maks', 100)],
            'anggota.*' => ['integer', 'distinct', Rule::exists('members', 'id_member')->whereNull('diblokir_pada')],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'anggota.required' => 'Pilih minimal satu anggota.',
            'anggota.max' => 'Maksimal :max anggota dalam sekali kirim.',
            'anggota.*.exists' => 'Ada anggota terpilih yang sudah dinonaktifkan atau dihapus. Hapus dari daftar pilihan lalu kirim lagi.',
            'anggota.*.distinct' => 'Ada anggota yang terpilih dua kali.',
            'token.required' => 'Formulir kedaluwarsa. Muat ulang halaman.',
        ];
    }
}