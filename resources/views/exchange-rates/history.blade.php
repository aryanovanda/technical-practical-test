<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exchange Rate History</title>
    <link rel="stylesheet" href="{{ asset('css/exchange-rates.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('exchange-rates.index') }}">Rate<span>Sync</span></a>
        <nav aria-label="Main navigation">
            <a class="nav-link" href="{{ route('exchange-rates.index') }}">Exchange Rate</a>
            <a class="nav-link active" href="{{ route('exchange-rates.history') }}">History</a>
        </nav>
    </header>

    <main class="container">
        <section class="page-heading compact-heading">
            <div>
                <p class="eyebrow">Exchange rate management</p>
                <h1>Exchange Rate History</h1>
                <p class="subtitle">Browse every stored exchange rate and narrow results by currency or provider date.</p>
            </div>
            <a class="button button-secondary" href="{{ route('exchange-rates.index') }}">Back to latest rates</a>
        </section>

        <section class="card">
            <form class="filter-form" method="GET" action="{{ route('exchange-rates.history') }}" aria-label="Filter exchange rates">
                <div class="filter-field">
                    <label for="currency">Currency</label>
                    <select id="currency" name="currency" aria-describedby="currency-help">
                        <option value="">All currencies</option>
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency }}" @selected(($filters['currency'] ?? null) === $currency)>{{ $currency }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-field">
                    <label for="date">Rate date</label>
                    <input id="date" name="date" type="date" value="{{ $filters['date'] ?? '' }}" aria-describedby="date-help">
                </div>
                <div class="filter-actions">
                    <button class="button button-primary" type="submit">Apply filters</button>
                    <a class="clear-link" href="{{ route('exchange-rates.history') }}">Clear</a>
                </div>
            </form>

            <div class="table-wrap" role="region" aria-label="Exchange rate history table">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Currency</th>
                            <th scope="col" class="align-right">Rate</th>
                            <th scope="col">Source</th>
                            <th scope="col">ERP Status</th>
                            <th scope="col">Synced at</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rates as $rate)
                            <tr>
                                <td>{{ $rate->rate_date->format('d-m-Y') }}</td>
                                <td><strong>{{ $rate->currency }}</strong></td>
                                <td class="align-right">{{ number_format((float) $rate->rate, 2, ',', '.') }}</td>
                                <td>{{ $rate->source }}</td>
                                <td><span class="status status-{{ strtolower(str_replace('_', '-', $rate->erp_status->value)) }}" title="ERP synchronization status">{{ str_replace('_', ' ', $rate->erp_status->value) }}</span></td>
                                <td>{{ $rate->synced_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-state" role="status">No exchange-rate records match the selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($rates->hasPages())
                <nav class="pagination" aria-label="History pagination">
                    @if ($rates->onFirstPage())
                        <span class="pagination-link disabled" aria-disabled="true">Previous</span>
                    @else
                        <a class="pagination-link" href="{{ $rates->previousPageUrl() }}" rel="prev">Previous</a>
                    @endif
                    <span class="pagination-summary" aria-live="polite" aria-atomic="true">Page {{ $rates->currentPage() }} of {{ $rates->lastPage() }} · {{ $rates->total() }} records</span>
                    @if ($rates->hasMorePages())
                        <a class="pagination-link" href="{{ $rates->nextPageUrl() }}" rel="next">Next</a>
                    @else
                        <span class="pagination-link disabled" aria-disabled="true">Next</span>
                    @endif
                </nav>
            @endif
        </section>
    </main>
</body>
</html>
