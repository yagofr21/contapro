<?php

namespace App\Modules\Reading\Reports;

/**
 * Leitura de um período, por dia e por livro. Livros da Amazon sem vínculo usam a chave "amz-ASIN".
 *
 * @phpstan-type Entry array{amazon: int, usb: int, manual: int, highlights: int, notes: int, positions: int}
 */
final readonly class PeriodReport
{
    public const array EMPTY = ['amazon' => 0, 'usb' => 0, 'manual' => 0, 'highlights' => 0, 'notes' => 0, 'positions' => 0];

    /**
     * @param  array<string, array<int|string, Entry>>  $days  todos os dias do período, com os livros de cada um
     * @param  array<int|string, string>  $titles
     * @param  int  $undatedMs  tempo do Kindle medido na semana, mas sem dia conhecido
     */
    public function __construct(public array $days, public array $titles, public int $undatedMs = 0) {}

    /**
     * Um registro manual pode repetir a sessão do Kindle; vale o maior dos dois.
     *
     * @param  Entry  $entry
     */
    public static function entryMs(array $entry): int
    {
        return max($entry['amazon'] + $entry['usb'], $entry['manual']);
    }

    public function dayMs(string $date): int
    {
        return array_sum(array_map(self::entryMs(...), $this->days[$date] ?? []));
    }

    public function isActive(string $date): bool
    {
        return ($this->days[$date] ?? []) !== [];
    }

    public function totalMs(): int
    {
        return array_sum(array_map($this->dayMs(...), array_keys($this->days)));
    }

    public function activeDays(): int
    {
        return count(array_filter($this->days));
    }

    public function timedDays(): int
    {
        return count(array_filter(array_keys($this->days), fn (string $date): bool => $this->dayMs($date) > 0));
    }

    public function longestStreak(): int
    {
        $best = $current = 0;
        foreach ($this->days as $books) {
            $current = $books === [] ? 0 : $current + 1;
            $best = max($best, $current);
        }

        return $best;
    }

    /** @return list<array{key: int|string, title: string, ms: int, days: int, highlights: int, notes: int}> */
    public function books(): array
    {
        $books = [];
        foreach ($this->days as $entries) {
            foreach ($entries as $key => $entry) {
                $books[$key] ??= ['key' => $key, 'title' => $this->titles[$key], 'ms' => 0, 'days' => 0, 'highlights' => 0, 'notes' => 0];
                $books[$key]['ms'] += self::entryMs($entry);
                $books[$key]['days']++;
                $books[$key]['highlights'] += $entry['highlights'];
                $books[$key]['notes'] += $entry['notes'];
            }
        }
        usort($books, fn (array $a, array $b): int => [$b['ms'], $b['days'], $b['highlights']] <=> [$a['ms'], $a['days'], $a['highlights']]);

        return $books;
    }
}
