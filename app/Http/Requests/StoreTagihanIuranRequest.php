<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTagihanIuranRequest extends FormRequest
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
            'unit_id' => ['required', 'exists:units,id'],
            'periode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tagihan_iurans', 'periode')
                    ->where('unit_id', $this->input('unit_id')),
            ],
            'nominal' => ['required', 'integer', 'min:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unit_id.required' => 'Unit / kamar wajib dipilih.',
            'unit_id.exists' => 'Unit yang dipilih tidak ditemukan.',
            'periode.required' => 'Periode tagihan wajib diisi (contoh: Januari 2027).',
            'periode.unique' => 'Tagihan untuk unit dan periode tersebut sudah ada.',
            'nominal.required' => 'Nominal iuran wajib diisi.',
            'nominal.integer' => 'Nominal iuran harus berupa angka.',
            'nominal.min' => 'Nominal iuran minimal Rp 1.000.',
        ];
    }
}
