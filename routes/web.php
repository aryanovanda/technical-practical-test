<?php

use App\Http\Controllers\ExchangeRateController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/exchange-rates');

Route::get('/exchange-rates', [ExchangeRateController::class, 'index'])
    ->name('exchange-rates.index');
Route::post('/exchange-rates/fetch', [ExchangeRateController::class, 'fetch'])
    ->name('exchange-rates.fetch');