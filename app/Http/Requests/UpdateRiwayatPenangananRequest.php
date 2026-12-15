<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRiwayatPenangananRequest extends FormRequest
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
            'tiket_laporan_id' => ['required', 'exists:tiket_laporans,id'],
            'status_update' => ['required', Rule::in(['pending', 'proses', 'selesai'])],
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'foto_hasil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tiket_laporan_id.required' => 'Tiket laporan wajib dipilih.',
            'tiket_laporan_id.exists' => 'Tiket laporan tidak ditemukan.',
            'status_update.required' => 'Status penanganan wajib dipilih.',
            'status_update.in' => 'Status harus berupa pending, proses, atau selesai.',
            'catatan.required' => 'Catatan penanganan wajib diisi.',
            'catatan.min' => 'Catatan penanganan minimal 5 karakter.',
            'foto_hasil.image' => 'Foto hasil harus berupa gambar.',
            'foto_hasil.mimes' => 'Format foto hasil harus JPG, JPEG, PNG, atau WEBP.',
            'foto_hasil.max' => 'Ukuran foto hasil maksimal 2 MB.',
        ];
    }
}
