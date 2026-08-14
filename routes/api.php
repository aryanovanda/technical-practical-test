<?php

use App\Http\Controllers\MockErpController;
use Illuminate\Support\Facades\Route;

Route::post('/mock-erp/exchange-rate', [MockErpController::class, 'store']);
