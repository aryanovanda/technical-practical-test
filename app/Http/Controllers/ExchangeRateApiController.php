<?php

namespace App\Http\Controllers;

use App\Enums\ErpStatus;
use App\Exceptions\ErpSynchronizationException;
use App\Exceptions\ExternalExchangeRateException;
use App\Models\ExchangeRate;
use App\Services\ErpSyncService;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExchangeRateApiController extends Controller
{
    public function index(): JsonResponse
    {
        $rates = ExchangeRate::query()
            ->whereIn('currency', config('exchange_rates.currencies'))
            ->orderByDesc('rate_date')
            ->orderBy('currency')
            ->get()
            ->unique('currency')
            ->sortBy(fn (ExchangeRate $rate): int => array_search($rate->currency, config('exchange_rates.currencies'), true))
            ->values();

        return $this->success('Latest exchange rates retrieved successfully.', $rates);
    }

    public function history(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'currency' => ['nullable', 'string', Rule::in(config('exchange_rates.currencies'))],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $rates = ExchangeRate::query()
            ->when($filters['currency'] ?? null, fn ($query, string $currency) => $query->byCurrency($currency))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->byDate($date))
            ->orderByDesc('rate_date')
            ->orderBy('currency')
            ->paginate(15)
            ->withQueryString();

        return $this->success('Exchange rate history retrieved successfully.', $rates);
    }

    public function fetch(ExchangeRateService $exchangeRateService): JsonResponse
    {
        try {
            $rates = $exchangeRateService->fetchAndStoreLatestRates();
        } catch (ExternalExchangeRateException $exception) {
            return $this->error('Failed to retrieve exchange rate.', 502);
        }

        return $this->success('Exchange rates retrieved successfully.', $rates->values());
    }

    public function sync(Request $request, ExchangeRate $exchangeRate, ErpSyncService $erpSyncService): JsonResponse
    {
        $request->validate([
            'simulate_failure' => ['nullable', 'boolean'],
        ]);

        if ($exchangeRate->erp_status === ErpStatus::Synced) {
            return $this->error('This rate has already been synchronized to ERP.', 422);
        }

        try {
            $rate = $erpSyncService->sync($exchangeRate, $request->boolean('simulate_failure'));
        } catch (ErpSynchronizationException $exception) {
            return $this->error('Failed to synchronize rate to ERP.', 502);
        }

        return $this->success('Rate synchronized successfully.', $rate);
    }

    private function success(string $message, mixed $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
