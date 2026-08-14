<?php

namespace App\Services;

use App\Enums\ErpStatus;
use App\Exceptions\ErpSynchronizationException;
use App\Models\ExchangeRate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ErpSyncService
{
    /**
     * @throws ErpSynchronizationException
     */
    public function sync(ExchangeRate $exchangeRate, bool $simulateFailure = false): ExchangeRate
    {
        $endpoint = config('services.erp.exchange_rate_url');

        if ($simulateFailure) {
            $endpoint .= '?simulate_failure=1';
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->post($endpoint, [
                    'currency' => $exchangeRate->currency,
                    'rate' => (float) $exchangeRate->rate,
                    'date' => $exchangeRate->rate_date->toDateString(),
                ]);
        } catch (\Throwable $exception) {
            Log::error('ERP synchronization connection failed.', [
                'exchange_rate_id' => $exchangeRate->id,
                'exception' => $exception->getMessage(),
            ]);

            $this->markAsFailed($exchangeRate);

            throw new ErpSynchronizationException();
        }

        $payload = $response->json();

        if (! $response->successful() || ! is_array($payload) || ($payload['success'] ?? false) !== true) {
            Log::warning('ERP synchronization failed.', [
                'exchange_rate_id' => $exchangeRate->id,
                'status' => $response->status(),
                'erp_message' => is_array($payload) ? ($payload['message'] ?? null) : null,
            ]);

            $this->markAsFailed($exchangeRate);

            throw new ErpSynchronizationException();
        }

        return DB::transaction(function () use ($exchangeRate): ExchangeRate {
            $exchangeRate->forceFill([
                'erp_status' => ErpStatus::Synced,
                'synced_at' => now(),
            ])->save();

            return $exchangeRate->refresh();
        });
    }

    private function markAsFailed(ExchangeRate $exchangeRate): void
    {
        DB::transaction(function () use ($exchangeRate): void {
            $exchangeRate->forceFill([
                'erp_status' => ErpStatus::Failed,
                'synced_at' => null,
            ])->save();
        });
    }
}
