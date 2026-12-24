<?php

namespace App\Modules\MarketData\Providers;

use App\Modules\MarketData\Exceptions\MarketDataException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Daily CDI published by Banco Central do Brasil (SGS series 12).
 */
class BcbCdiRateProvider
{
    /**
     * Only business days are published, so weekends and holidays are absent.
     *
     * @return array<string, numeric-string> Daily rate in percent keyed by date (Y-m-d), oldest first.
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        try {
            $response = Http::acceptJson()
                ->connectTimeout((int) config('services.bcb.connect_timeout'))
                ->timeout((int) config('services.bcb.timeout'))
                ->get((string) config('services.bcb.cdi_url'), [
                    'formato' => 'json',
                    'dataInicial' => $from->format('d/m/Y'),
                    'dataFinal' => $to->format('d/m/Y'),
                ]);
        } catch (ConnectionException $exception) {
            throw new MarketDataException('Não foi possível conectar ao Banco Central.', previous: $exception);
        }

        if ($response->status() === 404) {
            return [];
        }

        $rows = $response->json();
        if (! $response->successful() || ! is_array($rows)) {
            throw new MarketDataException("Falha ao consultar o CDI no Banco Central (HTTP {$response->status()}).");
        }

        $rates = [];
        foreach ($rows as $row) {
            $date = is_array($row) ? ($row['data'] ?? null) : null;
            $rate = is_array($row) ? ($row['valor'] ?? null) : null;
            if (! is_string($date) || ! CarbonImmutable::hasFormat($date, 'd/m/Y')
                || ! is_string($rate) || preg_match('/^\d+(\.\d+)?$/', $rate) !== 1) {
                throw new MarketDataException('O Banco Central retornou uma taxa CDI inválida.');
            }
            $rates[CarbonImmutable::createFromFormat('!d/m/Y', $date)->toDateString()] = $rate;
        }
        ksort($rates);

        return $rates;
    }
}
