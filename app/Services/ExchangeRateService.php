<?php

namespace App\Services;

use App\Enums\ErpStatus;
use App\Exceptions\ExternalExchangeRateException;
use App\Models\ExchangeRate;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    /**
     * Retrieve IDR rates for all supported currencies and persist only missing
     * currency/date records. This makes repeated fetches idempotent.
     *
     * @return Collection<int, ExchangeRate>
     *
     * @throws ExternalExchangeRateException
     */
    public function fetchAndStoreLatestRates(): Collection
    {
        $rates = collect(config('exchange_rates.currencies'))
            ->map(fn (string $currency): array => $this->fetchRate($currency));

        return DB::transaction(function () use ($rates): Collection {
            return $rates->map(function (array $rate): ExchangeRate {
                try {
                    return ExchangeRate::query()->firstOrCreate(
                        [
                            'currency' => $rate['currency'],
                            'rate_date' => $rate['rate_date'],
                        ],
                        [
                            'rate' => $rate['rate'],
                            'source' => config('exchange_rates.provider'),
                            'erp_status' => ErpStatus::NotSynced,
                        ],
                    );
                } catch (QueryException $exception) {
                    // The database unique key remains the final protection when
                    // two fetch requests run concurrently.
                    $existingRate = ExchangeRate::query()
                        ->where('currency', $rate['currency'])
                        ->whereDate('rate_date', $rate['rate_date'])
                        ->first();

                    if ($existingRate !== null) {
                        return $existingRate;
                    }

                    throw $exception;
                }
            });
        });
    }

    /**
     * @return array{currency: string, rate: string, rate_date: string}
     *
     * @throws ExternalExchangeRateException
     */
    private function fetchRate(string $currency): array
    {
        $baseCurrency = config('exchange_rates.base_currency');
        $url = sprintf(
            '%s/rate/%s/%s',
            rtrim((string) config('exchange_rates.api_url'), '/'),
            $currency,
            $baseCurrency,
        );

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout((int) config('exchange_rates.timeout'))
                ->get($url);
        } catch (\Throwable $exception) {
            Log::error('Exchange-rate provider connection failed.', [
                'currency' => $currency,
                'exception' => $exception->getMessage(),
            ]);

            throw new ExternalExchangeRateException();
        }

        if (! $response->successful()) {
            Log::warning('Exchange-rate provider returned an unsuccessful response.', [
                'currency' => $currency,
                'status' => $response->status(),
            ]);

            throw new ExternalExchangeRateException();
        }

        $payload = $response->json();

        if (! is_array($payload)
            || ($payload['base'] ?? null) !== $currency
            || ($payload['quote'] ?? null) !== $baseCurrency
            || ! isset($payload['date'], $payload['rate'])
            || ! is_numeric($payload['rate'])
            || (float) $payload['rate'] <= 0
        ) {
            Log::warning('Exchange-rate provider returned an invalid response.', [
                'currency' => $currency,
                'payload_keys' => is_array($payload) ? array_keys($payload) : [],
            ]);

            throw new ExternalExchangeRateException();
        }

        try {
            $rateDate = CarbonImmutable::createFromFormat('!Y-m-d', (string) $payload['date']);

            if ($rateDate === false || $rateDate->format('Y-m-d') !== $payload['date']) {
                throw new \InvalidArgumentException('Invalid provider date.');
            }
        } catch (\Throwable $exception) {
            Log::warning('Exchange-rate provider returned an invalid date.', [
                'currency' => $currency,
                'date' => $payload['date'],
            ]);

            throw new ExternalExchangeRateException();
        }

        return [
            'currency' => $currency,
            'rate' => number_format((float) $payload['rate'], 6, '.', ''),
            'rate_date' => $rateDate->toDateString(),
        ];
    }
}
