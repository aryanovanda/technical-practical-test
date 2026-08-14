# Currency Rate Management & ERP Synchronization

Aplikasi Laravel untuk mengelola kurs mata uang, menyimpan ke database MySQL, dan melakukan sinkronisasi dengan Mock ERP API.

---

## 📋 Daftar Isi

1. [Instalasi](#instalasi)
2. [Environment Configuration](#environment-configuration)
3. [Database Migration](#database-migration)
4. [Menjalankan Aplikasi](#menjalankan-aplikasi)
5. [API yang Digunakan](#api-yang-digunakan)
6. [Menjalankan Testing](#menjalankan-testing)

---

## 📦 Instalasi

### Prerequisites

Pastikan sudah terinstall:
- PHP 8.2+
- MySQL 8.0+
- Composer
- Git

### Langkah-langkah

#### 1. Masuk ke Folder Project

```bash
cd c:\xampp\htdocs\technical-practical-test
```

#### 2. Install Dependencies

```bash
composer install
```

#### 3. Copy Environment File

```bash
copy .env.example .env
```

#### 4. Generate Application Key

```bash
php artisan key:generate
```

#### 5. Buat Database

```bash
mysql -u root -p
mysql> CREATE DATABASE test_programmer;
mysql> EXIT;
```

#### 6. Jalankan Migration

```bash
php artisan migrate
```

#### 7. Seed Demo Data (Optional)

```bash
php artisan db:seed --class=ExchangeRateSeeder
```

---

## ⚙️ Environment Configuration

Edit `.env` dan pastikan ini benar:

```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=test_programmer
DB_USERNAME=root
DB_PASSWORD=

# Exchange Rate API (sudah benar, jangan diubah)
EXCHANGE_RATE_PROVIDER=frankfurter
EXCHANGE_RATE_API_URL=https://api.frankfurter.dev/v2
EXCHANGE_RATE_TIMEOUT=10
```

Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` dengan konfigurasi MySQL Anda.

---

## 🗄️ Database Migration

### Struktur Tabel

Migration membuat tabel `exchange_rates` dengan:

| Field | Tipe | Keterangan |
|-------|------|-----------|
| id | BIGINT | Primary key |
| currency | VARCHAR(3) | Kode mata uang (USD, EUR, SGD) |
| rate | DECIMAL(18,6) | Nilai kurs ke IDR |
| rate_date | DATE | Tanggal kurs |
| source | VARCHAR(100) | Sumber (Frankfurter) |
| erp_status | VARCHAR(20) | NOT_SYNCED, SYNCED, FAILED |
| synced_at | TIMESTAMP | Waktu sync terakhir |
| created_at | TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | Waktu diupdate |

**Constraint:** `UNIQUE(currency, rate_date)` - Mencegah duplikat

---

## 🚀 Menjalankan Aplikasi

### Option 1: PHP Built-in Server (Recommended)

```bash
php artisan serve
```

Buka browser: **http://localhost:8000/exchange-rates**

### Option 2: Apache/XAMPP

```
http://localhost/technical-practical-test/public/exchange-rates
```

---

## 🌐 API yang Digunakan

### Frankfurter API

**URL:** `https://api.frankfurter.dev/v2`

**Keuntungan:**
- ✅ Tidak butuh API Key
- ✅ Mendukung IDR
- ✅ Stabil dan reliable
- ✅ Mata uang: USD, EUR, SGD

**Contoh Request:**

```
GET https://api.frankfurter.dev/v2/rate/USD/IDR
```

**Contoh Response:**

```json
{
  "base": "USD",
  "quote": "IDR",
  "rate": 16250.0,
  "date": "2026-08-14"
}
```

### REST API Endpoints

#### Get Latest Rates

```bash
GET /api/exchange-rates
```

#### Get History dengan Filter

```bash
GET /api/exchange-rates/history?currency=USD&date=2026-08-14
```

#### Fetch dari External API

```bash
POST /api/exchange-rates/fetch
```

#### Sync ke ERP

```bash
POST /api/exchange-rates/1/sync
```

#### Mock ERP Endpoint

```bash
POST /api/mock-erp/exchange-rate
```

Body:
```json
{
  "currency": "USD",
  "rate": 16250.0,
  "date": "2026-08-14"
}
```

---

## 🧪 Menjalankan Testing

### Jalankan Semua Tests

```bash
php artisan test
```

### Expected Output

```
Tests:    11 PASSED (36 assertions)
Duration: 2.31s
```

### Tests mencakup:

✅ Database operations  
✅ External API integration  
✅ REST API endpoints  
✅ ERP synchronization  
✅ Retry mechanism  
✅ Mock ERP API  
✅ Input validation  

---

## ✅ Checklist Setup

- ✅ Install dependencies (`composer install`)
- ✅ Copy `.env.example` ke `.env`
- ✅ Generate key (`php artisan key:generate`)
- ✅ Create database (`CREATE DATABASE test_programmer`)
- ✅ Run migration (`php artisan migrate`)
- ✅ Run application (`php artisan serve`)
- ✅ Run tests (`php artisan test`)

---

## 📝 Quick Commands

```bash
# Install
composer install

# Setup
php artisan key:generate
php artisan migrate
php artisan db:seed --class=ExchangeRateSeeder

# Run
php artisan serve

# Test
php artisan test

# View logs
tail -f storage/logs/laravel.log
```

---

## 📚 Dokumentasi Lengkap

Lihat file lainnya untuk info lebih detail:

- **README_SETUP.md** - Panduan lengkap setup
- **TECHNICAL_DOCUMENTATION.md** - Dokumentasi teknis
- **REQUIREMENT_TRACEABILITY.md** - Pemetaan requirement
- **FINAL_STATUS_REPORT.md** - Status project

---

**Good luck! 🚀**
