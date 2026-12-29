<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class TicketUrgency
{
    public const DEFAULT = 'sedang';

    public const OPTIONS = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        'darurat' => 'Darurat',
    ];

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && array_key_exists($value, self::OPTIONS);
    }

    public static function validated(Request $request): array
    {
        return Validator::make($request->only('urgensi'), [
            'urgensi' => ['sometimes', 'required', 'string', Rule::in(array_keys(self::OPTIONS))],
        ], [
            'urgensi.required' => 'Pilih tingkat urgensi laporan.',
            'urgensi.string' => 'Tingkat urgensi tidak valid.',
            'urgensi.in' => 'Tingkat urgensi tidak valid.',
        ])->validate();
    }
}
