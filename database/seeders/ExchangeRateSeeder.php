<?php

namespace Database\Seeders;

use App\Enums\ErpStatus;
use App\Models\ExchangeRate;
use Illuminate\Database\Seeder;

class ExchangeRateSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->toDateString();

        foreach ([
            ['currency' => 'USD', 'rate' => 16250],
            ['currency' => 'EUR', 'rate' => 18950],
            ['currency' => 'SGD', 'rate' => 12700],
        ] as $rate) {
            ExchangeRate::query()->updateOrCreate(
                ['currency' => $rate['currency'], 'rate_date' => $today],
                [
                    'rate' => $rate['rate'],
                    'source' => 'demo-seeder',
                    'erp_status' => ErpStatus::NotSynced,
                    'synced_at' => null,
                ],
            );
        }
    }
}
