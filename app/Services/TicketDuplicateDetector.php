<?php

namespace App\Services;

use App\Models\TiketLaporan;
use Illuminate\Http\Request;

final class TicketDuplicateDetector
{
    private const MAX_MATCHES = 3;

    public static function normalize(string $title): string
    {
        $title = mb_strtolower($title, 'UTF-8');

        return trim(preg_replace('/[\p{P}\p{Z}\s]+/u', ' ', $title) ?? $title);
    }

    /**
     * Match normalized titles or titles with substantial word overlap.
     * This is advisory, not a guarantee that the physical defect is identical.
     */
    public static function similar(string $first, string $second): bool
    {
        $a = self::normalize($first);
        $b = self::normalize($second);

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        $wordsA = array_unique(explode(' ', $a));
        $wordsB = array_unique(explode(' ', $b));

        // Short titles require an exact match; avoid overmatching generic words.
        if (count($wordsA) < 4 || count($wordsB) < 4) {
            return false;
        }

        $intersection = count(array_intersect($wordsA, $wordsB));
        $union = count(array_unique(array_merge($wordsA, $wordsB)));

        return $intersection * 5 >= $union * 4;
    }

    /**
     * Only active tickets of the same authenticated resident, unit, and category.
     * No other resident's data may be shown, even in a shared unit.
     */
    public function find(int $userId, int $unitId, string $category, string $title): array
    {
        $matches = [];

        $tickets = TiketLaporan::query()
            ->select(['id', 'judul', 'status', 'created_at'])
            ->where('user_id', $userId)
            ->where('unit_id', $unitId)
            ->where('kategori', $category)
            ->whereIn('status', ['pending', 'proses'])
            ->orderByDesc('id')
            ->cursor();

        foreach ($tickets as $ticket) {
            if (! self::similar($title, $ticket->judul)) {
                continue;
            }

            $matches[] = [
                'id' => (int) $ticket->getKey(),
                'judul' => $ticket->judul,
                'nomor_tiket' => $ticket->nomor_tiket,
                'status' => $ticket->status,
            ];

            if (count($matches) >= self::MAX_MATCHES) {
                break;
            }
        }

        return $matches;
    }

    /**
     * Bind the explicit acknowledgement to this payload and candidate list.
     * It is not an authorization token; access is enforced by the find query.
     */
    public function fingerprint(int $userId, int $unitId, string $category, string $title, array $matches): string
    {
        return hash('sha256', serialize([
            $userId,
            $unitId,
            $category,
            self::normalize($title),
            array_column($matches, 'id'),
        ]));
    }

    public function confirmed(Request $request, string $fingerprint): bool
    {
        $submitted = $request->input('duplicate_fingerprint');

        return $request->boolean('confirm_duplicate')
            && is_string($submitted)
            && hash_equals($fingerprint, $submitted);
    }
}
