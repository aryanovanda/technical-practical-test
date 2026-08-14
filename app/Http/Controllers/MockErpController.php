<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MockErpController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'currency' => ['required', 'string', Rule::in(config('exchange_rates.currencies'))],
            'rate' => ['required', 'numeric', 'gt:0'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        if ($request->boolean('simulate_failure')) {
            return response()->json([
                'success' => false,
                'message' => 'ERP connection failed',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Rate synchronized successfully',
        ]);
    }
}
