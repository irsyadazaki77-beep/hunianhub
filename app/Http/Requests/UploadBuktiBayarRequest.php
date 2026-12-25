<?php

namespace App\Http\Requests;

use App\Models\TagihanIuran;
use Illuminate\Foundation\Http\FormRequest;

class UploadBuktiBayarRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tagihan = $this->route('tagihan');

        if (! $tagihan instanceof TagihanIuran) {
            $tagihan = TagihanIuran::find($tagihan);
        }

        return $tagihan !== null && (int) $this->user()?->id === (int) $tagihan->user_id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti_bayar.required' => 'File bukti transfer wajib dipilih.',
            'bukti_bayar.file' => 'Input bukti transfer harus berupa file yang valid.',
            'bukti_bayar.mimes' => 'Format file harus JPG, JPEG, PNG, WEBP, atau PDF.',
            'bukti_bayar.max' => 'Ukuran file maksimal 2 MB.',
        ];
    }
}
