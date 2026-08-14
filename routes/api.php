<?php

use App\Http\Controllers\ExchangeRateApiController;
use App\Http\Controllers\MockErpController;
use Illuminate\Support\Facades\Route;

Route::get('/exchange-rates', [ExchangeRateApiController::class, 'index']);
Route::get('/exchange-rates/history', [ExchangeRateApiController::class, 'history']);
Route::post('/exchange-rates/fetch', [ExchangeRateApiController::class, 'fetch']);
Route::post('/exchange-rates/{exchangeRate}/sync', [ExchangeRateApiController::class, 'sync']);
Route::post('/mock-erp/exchange-rate', [MockErpController::class, 'store']);