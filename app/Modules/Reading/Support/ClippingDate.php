<?php

namespace App\Modules\Reading\Support;

/** Lê a data escrita pelo Kindle na linha de detalhes de uma marcação, em português ou inglês. */
class ClippingDate
{
    private const array PORTUGUESE = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    private const array ENGLISH = ['january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december'];

    public static function parse(string $metadata): ?string
    {
        $metadata = mb_strtolower($metadata);
        if (preg_match('/\b(\d{1,2}) de (\p{L}+) de (\d{4})\b/u', $metadata, $parts) === 1) {
            [$day, $month, $year] = [(int) $parts[1], array_search($parts[2], self::PORTUGUESE, true), (int) $parts[3]];
        } elseif (preg_match('/\b([a-z]+) (\d{1,2}),? (\d{4})\b/', $metadata, $parts) === 1) {
            [$day, $month, $year] = [(int) $parts[2], array_search($parts[1], self::ENGLISH, true), (int) $parts[3]];
        } else {
            return null;
        }

        return $month !== false && checkdate($month + 1, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month + 1, $day) : null;
    }
}
