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
use Illuminate\View\View;

class ExchangeRateController extends Controller
{
    public function index(): View
    {
        $rates = ExchangeRate::query()
            ->whereIn('currency', config('exchange_rates.currencies'))
            ->orderByDesc('rate_date')
            ->orderBy('currency')
            ->get()
            ->unique('currency')
            ->sortBy(fn (ExchangeRate $rate): int => array_search($rate->currency, config('exchange_rates.currencies'), true));

        return view('exchange-rates.index', compact('rates'));
    }

    public function history(Request $request): View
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

        return view('exchange-rates.history', [
            'rates' => $rates,
            'currencies' => config('exchange_rates.currencies'),
            'filters' => $filters,
        ]);
    }

    public function fetch(ExchangeRateService $exchangeRateService): JsonResponse
    {
        try {
            $rates = $exchangeRateService->fetchAndStoreLatestRates();
        } catch (ExternalExchangeRateException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve exchange rate. Please try again.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Latest exchange rates have been retrieved successfully.',
            'data' => $rates->values(),
        ]);
    }

    public function sync(Request $request, ExchangeRate $exchangeRate, ErpSyncService $erpSyncService): JsonResponse
    {
        $request->validate([
            'simulate_failure' => ['nullable', 'boolean'],
        ]);

        if ($exchangeRate->erp_status === ErpStatus::Synced) {
            return response()->json([
                'success' => false,
                'message' => 'This rate has already been synchronized to ERP.',
            ], 422);
        }

        try {
            $rate = $erpSyncService->sync($exchangeRate, $request->boolean('simulate_failure'));
        } catch (ErpSynchronizationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to synchronize rate to ERP.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Rate synchronized successfully.',
            'data' => $rate,
        ]);
    }
}