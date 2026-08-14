# Currency Rate Management & ERP Synchronization - Technical Documentation

**Application for IT Programmer Technical Practical Test**

A Laravel application for managing exchange rates, synchronizing rates with a mock ERP system, and providing REST APIs.

---

## Project Overview

This application implements a **Currency Rate Management & ERP Synchronization** system that:

- Fetches exchange rates from an external API (Frankfurter)
- Stores exchange rates in MySQL database
- Prevents duplicate rate entries (unique currency + date constraint)
- Synchronizes rates to a Mock ERP API with retry capability
- Provides a user-friendly web dashboard and REST APIs
- Includes comprehensive testing and error handling

---

## Technology Stack

| Component      | Technology                          |
|---|---|
| **Backend**    | Laravel 11.x                        |
| **Database**   | MySQL 8.0+                         |
| **Frontend**   | Blade, HTML5, CSS3, Vanilla JS    |
| **External API** | Frankfurter (Exchange Rates)    |
| **Testing**    | PHPUnit (Feature + Unit tests)    |
| **API Client** | Laravel HTTP Client               |
| **Version Control** | Git                          |

---

## Installation & Setup

### Prerequisites

- PHP 8.2+
- Composer
- MySQL 8.0+
- Git

### Installation Steps

1. **Navigate to project:**
   ```bash
   cd c:\xampp\htdocs\test-programmer
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Copy environment file:**
   ```bash
   copy .env.example .env
   ```

4. **Generate application key:**
   ```bash
   php artisan key:generate
   ```

5. **Create database:**
   ```bash
   mysql -u root -p
   > CREATE DATABASE test_programmer;
   > EXIT;
   ```

6. **Run migrations:**
   ```bash
   php artisan migrate
   ```

7. **Seed demo data (optional):**
   ```bash
   php artisan db:seed --class=ExchangeRateSeeder
   ```

8. **Start application:**
   ```bash
   php artisan serve
   ```

Visit `http://localhost:8000/exchange-rates`

---

## Environment Configuration

Create `.env` file with:

```env
APP_NAME="Currency Rate Management"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=test_programmer
DB_USERNAME=root
DB_PASSWORD=

EXCHANGE_RATE_API_URL=https://api.frankfurter.app
EXCHANGE_RATE_PROVIDER=frankfurter
EXCHANGE_RATE_BASE_CURRENCY=IDR
EXCHANGE_RATE_TIMEOUT=10
EXCHANGE_RATE_CURRENCIES=USD,EUR,SGD

SERVICES_ERP_EXCHANGE_RATE_URL=http://localhost:8000/api/mock-erp/exchange-rate
```

---

## Database Design

### Table: `exchange_rates`

```sql
CREATE TABLE exchange_rates (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    currency VARCHAR(3) NOT NULL,
    rate DECIMAL(10,6) NOT NULL,
    rate_date DATE NOT NULL,
    source VARCHAR(50),
    erp_status VARCHAR(20) DEFAULT 'NOT_SYNCED',
    synced_at TIMESTAMP NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE KEY unique_currency_date (currency, rate_date)
);
```

**Fields:**

| Column | Type | Description |
|---|---|---|
| id | BIGINT | Primary key |
| currency | VARCHAR(3) | ISO code: USD, EUR, SGD |
| rate | DECIMAL(10,6) | Exchange rate value |
| rate_date | DATE | Rate effective date |
| source | VARCHAR(50) | Source provider |
| erp_status | VARCHAR(20) | Status: NOT_SYNCED, SYNCED, FAILED |
| synced_at | TIMESTAMP | Last sync timestamp |
| created_at | TIMESTAMP | Record creation time |
| updated_at | TIMESTAMP | Record update time |

**Constraints:**

- `PRIMARY KEY (id)` - Auto-increment unique identifier
- `UNIQUE (currency, rate_date)` - Prevents duplicate rates for same currency on same date

---

## Models

### ExchangeRate Model

**File**: `app/Models/ExchangeRate.php`

**Properties:**
- `$fillable` - Mass-assignable fields: currency, rate, rate_date, source, erp_status, synced_at
- `$casts` - Type casting: rate (decimal:6), rate_date (date), erp_status (ErpStatus enum), synced_at (datetime)

**Scopes:**
- `scopeByCurrency($query, $currency)` - Filter by currency
- `scopeByDate($query, $date)` - Filter by date
- `scopeNotSynced($query)` - Filter NOT_SYNCED records
- `scopeFailed($query)` - Filter FAILED records

---

## Enums

### ErpStatus Enum

**File**: `app/Enums/ErpStatus.php`

```php
enum ErpStatus: string {
    case NotSynced = 'NOT_SYNCED';
    case Synced = 'SYNCED';
    case Failed = 'FAILED';
}
```

**Usage**: `$rate->erp_status = ErpStatus::NotSynced`

---

## Services

### ExchangeRateService

**File**: `app/Services/ExchangeRateService.php`

**Responsibilities:**
- Fetch rates from Frankfurter API
- Parse and validate responses
- Save rates with duplicate prevention
- Handle external API errors
- Implement transaction safety

**Public Methods:**

```php
public function fetchAndStoreLatestRates(): Collection
```

**Process:**
1. Iterate supported currencies (USD, EUR, SGD)
2. Call `fetchRate()` for each currency
3. For each rate: `firstOrCreate()` with currency + rate_date
4. If duplicate (race condition), catch and return existing record
5. Return collection of rates (new or existing)

**Error Handling:**
- Connection timeout → `ExternalExchangeRateException`
- Non-200 HTTP status → `ExternalExchangeRateException`
- Invalid response format → `ExternalExchangeRateException`
- Invalid date format → `ExternalExchangeRateException`
- Missing required fields → `ExternalExchangeRateException`
- Rate <= 0 → `ExternalExchangeRateException`

**Logging:**
- `Log::error()` on connection failures
- `Log::warning()` on HTTP errors or invalid responses

---

### ErpSyncService

**File**: `app/Services/ErpSyncService.php`

**Responsibilities:**
- Send rates to Mock ERP API
- Handle success and failure responses
- Update rate status atomically
- Support failure simulation

**Public Methods:**

```php
public function sync(ExchangeRate $exchangeRate, bool $simulateFailure = false): ExchangeRate
```

**Process:**
1. Build Mock ERP endpoint URL
2. Append `?simulate_failure=1` if `$simulateFailure = true`
3. POST rate data to Mock ERP
4. Validate response structure and `success` field
5. If successful:
   - Update `erp_status = SYNCED`
   - Set `synced_at = now()`
6. If failed:
   - Call `markAsFailed()` to update `erp_status = FAILED`
   - Clear `synced_at`
   - Throw `ErpSynchronizationException`

**Error Handling:**
- Connection failure → `ErpSynchronizationException` + mark FAILED
- Non-200 or `success ≠ true` → `ErpSynchronizationException` + mark FAILED
- Logs errors with exchange_rate_id and ERP message

**Transaction Safety:**
- Uses `DB::transaction()` to ensure atomic updates
- Rollback on any exception

---

## Controllers

### ExchangeRateController (Web Routes)

**File**: `app/Http/Controllers/ExchangeRateController.php`

**Routes:**
- `GET /exchange-rates` → `index()` - Show dashboard
- `GET /exchange-rates/history` → `history()` - Show history with filters
- `POST /exchange-rates/fetch` → `fetch()` - Fetch latest rates (AJAX)
- `POST /exchange-rates/{exchangeRate}/sync` → `sync()` - Sync to ERP (AJAX)

**Methods:**

```php
public function index(): View
```
- Query latest rate per currency
- Sort by currency order and date
- Return view with rates

```php
public function history(Request $request): View
```
- Validate filters: currency (nullable), date (nullable)
- Apply filters if provided
- Paginate 15 records per page
- Return view with rates and filters

```php
public function fetch(ExchangeRateService $exchangeRateService): JsonResponse
```
- Inject service
- Call `fetchAndStoreLatestRates()`
- Return 200 + data on success
- Return 502 + safe error on failure

```php
public function sync(Request $request, ExchangeRate $exchangeRate, ErpSyncService $erpSyncService): JsonResponse
```
- Validate `simulate_failure` boolean parameter
- Check rate not already SYNCED
- Call `erpSyncService->sync()` with simulate_failure flag
- Return 200 + synced rate on success
- Return 502 + error on failure

---

### ExchangeRateApiController (API Routes)

**File**: `app/Http/Controllers/ExchangeRateApiController.php`

**Routes:**
- `GET /api/exchange-rates` → `index()`
- `GET /api/exchange-rates/history` → `history()`
- `POST /api/exchange-rates/fetch` → `fetch()`
- `POST /api/exchange-rates/{exchangeRate}/sync` → `sync()`

**Logic:** Same as ExchangeRateController but with JSON responses

**Response Format:**
```json
{
    "success": true,
    "message": "Description",
    "data": {...}
}
```

**Error Format:**
```json
{
    "success": false,
    "message": "Error description"
}
```

---

### MockErpController (Mock ERP API)

**File**: `app/Http/Controllers/MockErpController.php`

**Route:**
- `POST /api/mock-erp/exchange-rate` → `store()`

**Validation:**
- `currency` - Required, in (USD, EUR, SGD)
- `rate` - Required, numeric, > 0
- `date` - Required, date_format:Y-m-d

**Response Logic:**
- If `?simulate_failure=1` query param present → return failure response
- Otherwise → return success response

**Responses:**

Success (HTTP 200):
```json
{
    "success": true,
    "message": "Rate synchronized successfully"
}
```

Failure (HTTP 200):
```json
{
    "success": false,
    "message": "ERP connection failed"
}
```

---

## Routes

### Web Routes (`routes/web.php`)

```php
Route::redirect('/', '/exchange-rates');
Route::get('/exchange-rates', [ExchangeRateController::class, 'index'])
    ->name('exchange-rates.index');
Route::get('/exchange-rates/history', [ExchangeRateController::class, 'history'])
    ->name('exchange-rates.history');
Route::post('/exchange-rates/fetch', [ExchangeRateController::class, 'fetch'])
    ->name('exchange-rates.fetch');
Route::post('/exchange-rates/{exchangeRate}/sync', [ExchangeRateController::class, 'sync'])
    ->name('exchange-rates.sync');
```

### API Routes (`routes/api.php`)

```php
Route::get('/exchange-rates', [ExchangeRateApiController::class, 'index']);
Route::get('/exchange-rates/history', [ExchangeRateApiController::class, 'history']);
Route::post('/exchange-rates/fetch', [ExchangeRateApiController::class, 'fetch']);
Route::post('/exchange-rates/{exchangeRate}/sync', [ExchangeRateApiController::class, 'sync']);
Route::post('/mock-erp/exchange-rate', [MockErpController::class, 'store']);
```

---

## External API Integration

### Frankfurter API

**Provider**: https://api.frankfurter.app

**Why Frankfurter?**
- ✅ No API key required (free)
- ✅ Stable and reliable (ECB rates)
- ✅ Supports IDR base currency
- ✅ Simple JSON response format
- ✅ Suitable for Laravel HTTP Client

**Example Request:**
```bash
GET https://api.frankfurter.app/rate/USD/IDR
```

**Example Response:**
```json
{
    "base": "USD",
    "quote": "IDR",
    "date": "2026-08-14",
    "rate": 16250
}
```

**Integration:** See `ExchangeRateService::fetchRate()`

---

## Frontend Implementation

### Dashboard (`resources/views/exchange-rates/index.blade.php`)

**Features:**
- Display latest rate for each currency
- Show ERP sync status with visual badges
- Sync button for NOT_SYNCED and FAILED rates
- Get Latest Rate button to fetch new rates
- Notification area for messages

**Interactivity:**
- Fetch button loads rates via AJAX
- Sync button submits via AJAX with confirmation
- Notifications appear/disappear automatically
- Loading states on buttons

**Accessibility:**
- ARIA labels and roles
- Semantic HTML (table scope, heading hierarchy)
- Live region for notifications

### History (`resources/views/exchange-rates/history.blade.php`)

**Features:**
- Table showing all historical rates
- Filter by currency dropdown
- Filter by date input
- Pagination controls (15 per page)
- ERP status display

**Interactivity:**
- Form submit filters results
- Clear link resets filters
- Pagination links navigate pages

**Accessibility:**
- Form labeled properly
- Pagination with aria-label
- Status badges with titles

### Styling (`public/css/exchange-rates.css`)

**Design System:**
- CSS variables for colors and spacing
- Mobile-responsive breakpoints
- Flexbox and grid layouts
- Smooth transitions and animations

**Components:**
- Buttons (primary, secondary, sync button)
- Notifications (success, error)
- Status badges (not-synced, synced, failed)
- Tables with proper alignment
- Forms with inputs and selects
- Pagination controls

**Loading States:**
- Button spinner animation
- Disabled states with reduced opacity
- Cursor changes (pointer → wait)

---

### JavaScript (`public/js/exchange-rates.js`)

**Features:**
- Fetch API calls with CSRF token
- Notification management
- Loading state handling
- Dynamic table row rendering
- Confirmation dialogs
- Error handling

**Functions:**
- `showNotification(message, type)` - Display notification
- `setLoading(button, isLoading, label)` - Toggle button loading state
- `formatRate(rate)` - Format number with locale
- `formatDate(date)` - Reverse date format for display
- `createRateRow(rate)` - Build table row HTML
- `renderRates(rates)` - Replace table body with new rows
- `requestJson(url, body)` - POST/fetch with error handling

**Event Listeners:**
- Fetch button click → call API fetch endpoint
- Sync button click → confirm → call API sync endpoint
- Handle success/error responses

**AJAX Workflow:**
1. User clicks button
2. Button disabled, loading indicator shown
3. Fetch API POST request with CSRF token
4. Wait for response
5. Parse JSON and check success
6. Update DOM (render rows, show notification)
7. Re-enable button

---

## Testing

### Test Suite

**File**: `tests/Feature/ExchangeRateApiTest.php`

**Configuration**: `phpunit.xml`

### Running Tests

```bash
# All tests
php artisan test

# Feature tests only
php artisan test --testsuite=Feature

# Specific test
php artisan test tests/Feature/ExchangeRateApiTest.php
```

### Test Cases

| Test | Purpose | Assertions |
|---|---|---|
| `test_exchange_rate_can_be_saved` | Model creation | Database has record with correct values |
| `test_database_prevents_duplicate_currency_and_date` | Constraint validation | QueryException thrown on duplicate |
| `test_fetch_api_stores_all_supported_rates` | Fetch + Store | 3 rates created, values match |
| `test_fetch_api_returns_safe_error_when_provider_fails` | Error handling | 502 response, safe error message |
| `test_latest_and_history_api_return_expected_data` | API endpoints | JSON structure, pagination, filters |
| `test_mock_erp_api_returns_success_and_simulated_failure` | Mock ERP | Success response + simulate_failure works |
| `test_successful_erp_sync_marks_rate_as_synced` | Sync success | erp_status = SYNCED, synced_at set |
| `test_failed_erp_sync_marks_rate_as_failed` | Sync failure | erp_status = FAILED, synced_at null |
| `test_failed_rate_can_be_retried_and_synchronized` | Retry | Failed → retry → Synced |

### Test Utilities

**Http::fake()** - Mock external API responses without internet calls

**RefreshDatabase** - Reset database before each test

**Assertions:**
- `assertDatabaseHas()` - Verify record exists
- `assertDatabaseCount()` - Verify row count
- `assertOk()` - Verify HTTP 200
- `assertStatus()` - Verify specific HTTP status
- `assertJsonPath()` - Verify JSON value at path
- `assertExactJson()` - Verify exact JSON match

---

## Error Handling

### Application Exceptions

**ExternalExchangeRateException**
- Thrown when external API fails
- Controller catches and returns 502
- User sees: "Failed to retrieve exchange rate."

**ErpSynchronizationException**
- Thrown when ERP sync fails
- Controller catches and returns 502
- User sees: "Failed to synchronize rate to ERP."

### Error Responses

**500 Internal Server Error** - Not exposed to users
- Logs full error
- Returns generic message

**502 Bad Gateway** - External service failure
- Indicates upstream (API or ERP) issue
- Safe error message returned

**422 Unprocessable** - Validation failure
- Specific validation message
- Example: "This rate has already been synchronized to ERP."

### Logging

All errors logged to `storage/logs/laravel.log`:
- Exchange rate fetch errors
- ERP sync failures
- Database errors
- Request validation issues

---

## Security

### CSRF Protection

- Forms include `@csrf` Blade directive
- AJAX includes `X-CSRF-TOKEN` header from meta tag
- All POST/PUT/DELETE routes protected by middleware

### Input Validation

```php
$request->validate([
    'currency' => ['required', 'string', Rule::in(['USD', 'EUR', 'SGD'])],
    'rate' => ['required', 'numeric', 'gt:0'],
    'date' => ['required', 'date_format:Y-m-d'],
]);
```

### Mass Assignment

```php
class ExchangeRate extends Model {
    protected $fillable = [
        'currency', 'rate', 'rate_date', 'source', 'erp_status', 'synced_at'
    ];
}
```

Only listed fields can be mass-assigned.

### Credential Security

- API URLs and credentials in `.env` (not version controlled)
- No secrets in code or JavaScript
- No stack traces exposed to clients

### Database Protection

- Unique constraint enforces business logic
- Transactions prevent partial updates
- No raw SQL queries (Eloquent ORM)

---

## Project Structure

```
test-programmer/
├── app/
│   ├── Enums/
│   │   └── ErpStatus.php
│   ├── Exceptions/
│   │   ├── ExternalExchangeRateException.php
│   │   └── ErpSynchronizationException.php
│   ├── Http/
│   │   └── Controllers/
│   │       ├── ExchangeRateController.php
│   │       ├── ExchangeRateApiController.php
│   │       └── MockErpController.php
│   ├── Models/
│   │   └── ExchangeRate.php
│   └── Services/
│       ├── ExchangeRateService.php
│       └── ErpSyncService.php
├── database/
│   ├── migrations/
│   │   └── 2026_08_14_create_exchange_rates_table.php
│   └── seeders/
│       └── ExchangeRateSeeder.php
├── public/
│   ├── css/
│   │   └── exchange-rates.css
│   └── js/
│       └── exchange-rates.js
├── resources/
│   └── views/
│       └── exchange-rates/
│           ├── index.blade.php
│           └── history.blade.php
├── routes/
│   ├── web.php
│   └── api.php
├── tests/
│   ├── Feature/
│   │   ├── ExchangeRateApiTest.php
│   │   └── ExampleTest.php
│   └── Unit/
│       └── ExampleTest.php
├── .env.example
├── composer.json
├── phpunit.xml
└── README.md
```

---

## Development Workflow

### Local Development

```bash
# Start application
php artisan serve

# Run tests
php artisan test

# Seed database
php artisan db:seed

# Fresh database
php artisan migrate:fresh --seed
```

### Making Changes

1. Make code changes in relevant files (Controller, Service, Model)
2. Run tests to verify: `php artisan test`
3. Test manually in browser at `http://localhost:8000`
4. Commit with meaningful message: `git commit -m "description"`

### Git Workflow

```bash
# View commits
git log --oneline

# Add changes
git add .

# Commit
git commit -m "Feature: add exchange rate service"

# View status
git status
```

---

## Troubleshooting

### Database Connection Issues

**Error**: `SQLSTATE[HY000]: General error: 1030`

**Solution**:
1. Verify MySQL is running
2. Check `.env` database credentials
3. Ensure database exists: `CREATE DATABASE test_programmer;`

### External API Timeout

**Error**: `Failed to retrieve exchange rate. Please try again.`

**Solution**:
1. Verify Frankfurter API is accessible
2. Check internet connection
3. Increase timeout: `EXCHANGE_RATE_TIMEOUT=15`
4. Check logs: `tail -f storage/logs/laravel.log`

### Tests Fail

**Error**: `Table doesn't exist`

**Solution**:
```bash
php artisan migrate:refresh --env=testing
php artisan test
```

### Port Already in Use

**Error**: `port 8000 is already in use`

**Solution**:
```bash
php artisan serve --port=8001
```

---

## Performance Considerations

- **API Response Time**: Frankfurter typically 300-500ms
- **Database Queries**: Indexed unique key lookup < 10ms
- **Transaction Safety**: Minimal lock time (ms range)
- **Frontend**: No framework overhead, vanilla JS efficient

---

## Future Improvements

- [ ] Authentication and authorization
- [ ] Rate history charts (Chart.js)
- [ ] Additional currencies
- [ ] Webhook notifications
- [ ] Audit logging
- [ ] API rate limiting
- [ ] Real ERP integration
- [ ] Email notifications

---

## Support

For questions:
1. Review test cases in `tests/Feature/ExchangeRateApiTest.php`
2. Check service implementations in `app/Services/`
3. Review controller logic in `app/Http/Controllers/`
4. Check database migration for schema
5. Review this documentation

---

**Last Updated**: 2026-08-14  
**Laravel Version**: 11.x  
**PHP Version**: 8.2+  
**MySQL Version**: 8.0+
