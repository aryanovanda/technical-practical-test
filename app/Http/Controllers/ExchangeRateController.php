<?php

namespace App\Http\Controllers;

use App\Exceptions\ExternalExchangeRateException;
use App\Models\ExchangeRate;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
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
}
