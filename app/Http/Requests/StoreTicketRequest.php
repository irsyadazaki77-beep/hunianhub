<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'penghuni'
            && $this->user()->unit_id !== null;
    }

    public function rules(): array
    {
        return [
            'judul' => [
                'required',
                'string',
                'max:255'
            ],

            'kategori' => [
                'required',
                'in:air,listrik,wifi,kebersihan,lainnya'
            ],

            'deskripsi' => [
                'required',
                'string',
                'max:5000'
            ],

            'foto_bukti' => [
                'bail',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'extensions:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=1,min_height=1',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul laporan wajib diisi.',
            'judul.max' => 'Judul maksimal 255 karakter.',

            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori laporan tidak valid.',

            'deskripsi.required' => 'Deskripsi kerusakan wajib diisi.',
            'deskripsi.max' => 'Deskripsi maksimal 5000 karakter.',

            'foto_bukti.image' => 'File harus berupa gambar.',
            'foto_bukti.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto_bukti.extensions' => 'Gunakan ekstensi JPG, JPEG, PNG, atau WEBP.',
            'foto_bukti.dimensions' => 'Foto tidak dapat dibaca.',
            'foto_bukti.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
