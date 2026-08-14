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
            <a class="nav-link" href="#" aria-disabled="true">History <small>soon</small></a>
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

        <div id="notification" class="notification" role="alert" aria-live="polite" hidden></div>

        <section class="card" aria-labelledby="latest-rates-title">
            <div class="card-heading">
                <div>
                    <h2 id="latest-rates-title">Latest rates</h2>
                    <p>Rates are sourced from Frankfurter and stored per provider date.</p>
                </div>
                <span class="base-currency">Base: IDR</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Currency</th>
                            <th class="align-right">Rate</th>
                            <th>Date</th>
                            <th>ERP Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="exchange-rates-table">
                        @forelse ($rates as $rate)
                            <tr>
                                <td><strong>{{ $rate->currency }}</strong></td>
                                <td class="align-right">{{ number_format((float) $rate->rate, 2, ',', '.') }}</td>
                                <td>{{ $rate->rate_date->format('d-m-Y') }}</td>
                                <td><span class="status status-{{ strtolower(str_replace('_', '-', $rate->erp_status->value)) }}">{{ str_replace('_', ' ', $rate->erp_status->value) }}</span></td>
                                <td><span class="muted">Sync available in the next phase</span></td>
                            </tr>
                        @empty
                            <tr id="empty-state">
                                <td colspan="5" class="empty-state">No rates stored yet. Select <strong>Get Latest Rate</strong> to begin.</td>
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
