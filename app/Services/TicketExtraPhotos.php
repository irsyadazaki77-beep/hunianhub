<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class TicketExtraPhotos
{
    public const MAX_FILES = 4;

    public function validate(Request $request): array
    {
        $data = Validator::make($request->all(), [
            'foto_tambahan' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'foto_tambahan.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto_tambahan' => ['sometimes', 'boolean'],
        ])->validate();

        $files = array_values($data['foto_tambahan'] ?? []);

        if ($files !== [] && $request->boolean('hapus_foto_tambahan')) {
            throw ValidationException::withMessages([
                'foto_tambahan' => 'Pilih penggantian foto atau hapus semua foto tambahan, bukan keduanya.',
            ]);
        }

        return $files;
    }

    public function requirePrimary(array $files, bool $hasPrimary): void
    {
        if ($files !== [] && ! $hasPrimary) {
            throw ValidationException::withMessages([
                'foto_bukti' => 'Pilih satu foto utama sebelum mengunggah foto tambahan.',
            ]);
        }
    }

    public function store(array $files): array
    {
        $paths = [];

        try {
            foreach ($files as $file) {
                $path = $file->store('tiket-laporan/tambahan', 'local');

                if (! $path) {
                    throw new RuntimeException('Gagal menyimpan foto tambahan.');
                }

                $paths[] = $path;
            }
        } catch (Throwable $e) {
            $this->delete($paths);

            throw $e;
        }

        return $paths;
    }

    public function delete(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }
    }

    // Only an array index is accepted; the actual path comes from the database.
    public function pathFor(array $paths, mixed $index): ?string
    {
        if (! is_string($index) || ! preg_match('/^[0-3]$/D', $index)) {
            return null;
        }

        $path = $paths[(int) $index] ?? null;

        return is_string($path) && $path !== '' ? $path : null;
    }
}
