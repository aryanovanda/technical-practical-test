<?php

use App\Http\Controllers\ExchangeRateController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/exchange-rates');

Route::get('/exchange-rates', [ExchangeRateController::class, 'index'])
    ->name('exchange-rates.index');
Route::get('/exchange-rates/history', [ExchangeRateController::class, 'history'])
    ->name('exchange-rates.history');
Route::post('/exchange-rates/fetch', [ExchangeRateController::class, 'fetch'])
    ->name('exchange-rates.fetch');
Route::post('/exchange-rates/{exchangeRate}/sync', [ExchangeRateController::class, 'sync'])
    ->name('exchange-rates.sync');