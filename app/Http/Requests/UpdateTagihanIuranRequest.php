<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTagihanIuranRequest extends FormRequest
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
        $tagihan = $this->route('tagihan');

        return [
            'periode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tagihan_iurans', 'periode')
                    ->where('unit_id', $tagihan->unit_id)
                    ->ignore($tagihan->id),
            ],
            'nominal' => ['required', 'integer', 'min:1000'],
            'status' => ['required', Rule::in(['belum_bayar', 'menunggu_verifikasi', 'lunas'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.required' => 'Periode tagihan wajib diisi.',
            'periode.unique' => 'Tagihan untuk unit dan periode tersebut sudah ada.',
            'nominal.required' => 'Nominal iuran wajib diisi.',
            'nominal.integer' => 'Nominal iuran harus berupa angka.',
            'nominal.min' => 'Nominal iuran minimal Rp 1.000.',
            'status.in' => 'Status tagihan tidak valid.',
        ];
    }
}
