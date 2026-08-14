<?php

namespace Tests\Feature;

use App\Enums\ErpStatus;
use App\Models\ExchangeRate;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_exchange_rate_can_be_saved(): void
    {
        $rate = $this->makeRate();

        $this->assertDatabaseHas('exchange_rates', [
            'id' => $rate->id,
            'currency' => 'USD',
            'erp_status' => ErpStatus::NotSynced->value,
        ]);

        $this->assertSame('2026-08-14', $rate->rate_date->toDateString());
    }

    public function test_database_prevents_duplicate_currency_and_date(): void
    {
        $this->makeRate();

        $this->expectException(QueryException::class);

        // attempt to insert duplicate (same currency + rate_date)
        ExchangeRate::query()->create([
            'currency' => 'USD',
            'rate' => 16250,
            'rate_date' => '2026-08-14',
            'source' => 'test',
            'erp_status' => ErpStatus::NotSynced->value,
        ]);
    }

    public function test_fetch_api_stores_all_supported_rates(): void
    {
        Http::fake($this->providerResponses());

        $response = $this->postJson('/api/exchange-rates/fetch');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data');

        $this->assertDatabaseCount('exchange_rates', 3);
        $this->assertDatabaseHas('exchange_rates', ['currency' => 'EUR', 'rate' => '18950.000000']);
    }

    public function test_fetch_api_returns_safe_error_when_provider_fails(): void
    {
        Http::fake(['*' => Http::response([], 503)]);

        $response = $this->postJson('/api/exchange-rates/fetch');

        $response->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Failed to retrieve exchange rate.');

        $this->assertDatabaseCount('exchange_rates', 0);
    }

    public function test_latest_and_history_api_return_expected_data(): void
    {
        $this->makeRate(['currency' => 'USD', 'rate' => 16250]);
        $this->makeRate(['currency' => 'EUR', 'rate' => 18950]);

        $this->getJson('/api/exchange-rates')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/exchange-rates/history?currency=USD&date=2026-08-14')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.currency', 'USD');
    }

    public function test_mock_erp_api_returns_success_and_simulated_failure(): void
    {
        $payload = ['currency' => 'USD', 'rate' => 16250, 'date' => '2026-08-14'];

        $this->postJson('/api/mock-erp/exchange-rate', $payload)
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Rate synchronized successfully',
            ]);

        $this->postJson('/api/mock-erp/exchange-rate?simulate_failure=1', $payload)
            ->assertOk()
            ->assertExactJson([
                'success' => false,
                'message' => 'ERP connection failed',
            ]);
    }

    public function test_successful_erp_sync_marks_rate_as_synced(): void
    {
        $rate = $this->makeRate();
        Http::fake([$this->erpEndpoint() => Http::response(['success' => true, 'message' => 'Rate synchronized successfully'], 200)]);

        $response = $this->postJson("/api/exchange-rates/{$rate->id}/sync");

        $response->assertOk()->assertJsonPath('data.erp_status', ErpStatus::Synced->value);
        $this->assertDatabaseHas('exchange_rates', ['id' => $rate->id, 'erp_status' => ErpStatus::Synced->value]);
        $this->assertNotNull($rate->fresh()->synced_at);
    }

    public function test_failed_erp_sync_marks_rate_as_failed(): void
    {
        $rate = $this->makeRate();
        Http::fake([$this->erpEndpoint() => Http::response(['success' => false, 'message' => 'ERP connection failed'], 200)]);

        $this->postJson("/api/exchange-rates/{$rate->id}/sync")
            ->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('exchange_rates', ['id' => $rate->id, 'erp_status' => ErpStatus::Failed->value]);
        $this->assertNull($rate->fresh()->synced_at);
    }

    public function test_failed_rate_can_be_retried_and_synchronized(): void
    {
        $rate = $this->makeRate();

        // Use a closure-based fake that returns failure on first call, success on second
        $calls = 0;
        Http::fake(function ($request) use (&$calls) {
            $calls++;

            if ($calls === 1) {
                return Http::response(['success' => false], 200);
            }

            return Http::response(['success' => true], 200);
        });

        $this->postJson("/api/exchange-rates/{$rate->id}/sync")->assertStatus(502);

        $this->postJson("/api/exchange-rates/{$rate->id}/sync")
            ->assertOk()
            ->assertJsonPath('data.erp_status', ErpStatus::Synced->value);
    }

    private function makeRate(array $attributes = []): ExchangeRate
    {
        return ExchangeRate::query()->create(array_merge([
            'currency' => 'USD',
            'rate' => 16250,
            'rate_date' => '2026-08-14',
            'source' => 'test',
            'erp_status' => ErpStatus::NotSynced->value,
        ], $attributes));
    }

    private function providerResponses(): array
    {
        $baseUrl = rtrim(config('exchange_rates.api_url'), '/');

        return [
            "{$baseUrl}/rate/USD/IDR" => Http::response(['base' => 'USD', 'quote' => 'IDR', 'date' => '2026-08-14', 'rate' => 16250], 200),
            "{$baseUrl}/rate/EUR/IDR" => Http::response(['base' => 'EUR', 'quote' => 'IDR', 'date' => '2026-08-14', 'rate' => 18950], 200),
            "{$baseUrl}/rate/SGD/IDR" => Http::response(['base' => 'SGD', 'quote' => 'IDR', 'date' => '2026-08-14', 'rate' => 12700], 200),
        ];
    }

    private function erpEndpoint(): string
    {
        return config('services.erp.exchange_rate_url');
    }
}
