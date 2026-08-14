<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Exchange Rate Management</title>
    <link rel="stylesheet" href="{{ asset('css/exchange-rates.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('exchange-rates.index') }}">Rate<span>Sync</span></a>
        <nav aria-label="Main navigation">
            <a class="nav-link active" href="{{ route('exchange-rates.index') }}">Exchange Rate</a>
            <a class="nav-link" href="{{ route('exchange-rates.history') }}">History</a>
        </nav>
    </header>

    <main class="container">
        <section class="page-heading">
            <div>
                <p class="eyebrow">Currency rate management</p>
                <h1>Exchange Rate</h1>
                <p class="subtitle">Daily reference rates against IDR for USD, EUR, and SGD.</p>
            </div>
            <button id="fetch-rates-button" class="button button-primary" type="button" data-url="{{ route('exchange-rates.fetch') }}">
                <span class="button-label">Get Latest Rate</span>
                <span class="button-loader" aria-hidden="true"></span>
            </button>
        </section>

        <div id="notification" class="notification" role="alert" aria-live="assertive" aria-atomic="true" hidden></div>

        <section class="card" aria-labelledby="latest-rates-title">
            <div class="card-heading">
                <div>
                    <h2 id="latest-rates-title">Latest rates</h2>
                    <p>Rates are sourced from Frankfurter and stored per provider date.</p>
                </div>
                <span class="base-currency">Base: IDR</span>
            </div>

            <div class="table-wrap" role="region" aria-label="Latest exchange rates table">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Currency</th>
                            <th scope="col" class="align-right">Rate</th>
                            <th scope="col">Date</th>
                            <th scope="col">ERP Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody id="exchange-rates-table" data-sync-url-template="{{ url('exchange-rates/__RATE_ID__/sync') }}" aria-busy="false">
                        @forelse ($rates as $rate)
                            <tr>
                                <td><strong>{{ $rate->currency }}</strong></td>
                                <td class="align-right">{{ number_format((float) $rate->rate, 2, ',', '.') }}</td>
                                <td>{{ $rate->rate_date->format('d-m-Y') }}</td>
                                <td><span class="status status-{{ strtolower(str_replace('_', '-', $rate->erp_status->value)) }}" title="ERP synchronization status">{{ str_replace('_', ' ', $rate->erp_status->value) }}</span></td>
                                <td>
                                    @if ($rate->erp_status === \App\Enums\ErpStatus::Synced)
                                        <span class="muted">—</span>
                                    @else
                                        <button class="sync-button" type="button" data-sync-rate data-rate-id="{{ $rate->id }}" aria-label="Synchronize {{ $rate->currency }} exchange rate to ERP">Sync to ERP</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="empty-state">
                                <td colspan="5" class="empty-state" role="status">No rates stored yet. Select <strong>Get Latest Rate</strong> to begin.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script src="{{ asset('js/exchange-rates.js') }}" defer></script>
</body>
</html>
