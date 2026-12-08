<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusTiketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['pending', 'proses', 'selesai'])],
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'foto_hasil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status tiket wajib dipilih.',
            'status.in' => 'Status tiket harus berupa pending, proses, atau selesai.',
            'catatan.required' => 'Catatan penanganan wajib diisi saat mengubah status.',
            'catatan.min' => 'Catatan penanganan minimal 5 karakter.',
            'foto_hasil.image' => 'Foto hasil harus berupa gambar.',
            'foto_hasil.mimes' => 'Format foto hasil harus JPG, JPEG, PNG, atau WEBP.',
            'foto_hasil.max' => 'Ukuran foto hasil maksimal 2 MB.',
        ];
    }
}
