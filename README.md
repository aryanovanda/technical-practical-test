# Currency Rate Management & ERP Synchronization

Aplikasi Laravel untuk mengelola kurs mata uang, menyimpan ke database MySQL, dan melakukan sinkronisasi dengan Mock ERP API.

---

## 📋 Daftar Isi

1. [Cara Install](#cara-install)
2. [Konfigurasi Environment](#konfigurasi-environment)
3. [Database Migration](#database-migration)
4. [Menjalankan Aplikasi](#menjalankan-aplikasi)
5. [API yang Digunakan](#api-yang-digunakan)
6. [Cara Menjalankan Testing](#cara-menjalankan-testing)

---

## 📦 Cara Install

### Prerequisites

Pastikan sudah terinstall:
- **PHP 8.2+**
- **MySQL 8.0+**
- **Composer**
- **Git**

### Langkah-langkah Instalasi

#### 1. Clone atau Extract Project

```bash
cd c:\xampp\htdocs
# Project sudah ada di sini: technical-practical-test
```

#### 2. Masuk ke Folder Project

```bash
cd technical-practical-test
```

#### 3. Install Dependencies dengan Composer

```bash
composer install
```

Perintah ini akan mengunduh semua package yang diperlukan.

#### 4. Copy File Environment

```bash
copy .env.example .env
```

Atau manual: Salin file `.env.example` menjadi `.env`

#### 5. Generate Application Key

```bash
php artisan key:generate
```

Perintah ini akan generate `APP_KEY` yang aman di file `.env`.

#### 6. Buat Database

Buka MySQL client:

```bash
mysql -u root -p

mysql> CREATE DATABASE test_programmer;
mysql> EXIT;
```

Atau gunakan **phpMyAdmin** untuk membuat database `test_programmer`.

---

## ⚙️ Konfigurasi Environment

Edit file `.env` dan pastikan konfigurasi database benar:

### Database Configuration

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=test_programmer
DB_USERNAME=root
DB_PASSWORD=
```

**Sesuaikan:**
- `DB_USERNAME` - Username MySQL Anda (default: root)
- `DB_PASSWORD` - Password MySQL Anda (kosongkan jika tidak ada password)
- `DB_DATABASE` - Nama database (sudah dibuat di langkah sebelumnya)

### Application URL (Opsional)

Jika menggunakan Apache/XAMPP:

```env
APP_URL=http://localhost/technical-practical-test/public
```

Jika menggunakan `php artisan serve`:

```env
APP_URL=http://localhost:8000
```

### Exchange Rate API Configuration (Sudah Konfigurasi)

```env
EXCHANGE_RATE_PROVIDER=frankfurter
EXCHANGE_RATE_API_URL=https://api.frankfurter.dev/v2
EXCHANGE_RATE_TIMEOUT=10
```

Konfigurasi ini sudah benar. Tidak perlu diubah.

---

## 🗄️ Database Migration

### Jalankan Migration

Setelah database dibuat dan `.env` dikonfigurasi, jalankan:

```bash
php artisan migrate
```

Perintah ini akan membuat tabel `exchange_rates` dengan struktur:

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | BIGINT | Primary key auto-increment |
| currency | VARCHAR(3) | Kode mata uang (USD, EUR, SGD) |
| rate | DECIMAL(18,6) | Nilai kurs ke IDR |
| rate_date | DATE | Tanggal kurs |
| source | VARCHAR(100) | Sumber kurs (Frankfurter) |
| erp_status | VARCHAR(20) | Status sync (NOT_SYNCED, SYNCED, FAILED) |
| synced_at | TIMESTAMP | Waktu terakhir di-sync |
| created_at | TIMESTAMP | Waktu record dibuat |
| updated_at | TIMESTAMP | Waktu record diupdate |

**Constraint penting:**
```
UNIQUE(currency, rate_date)
```
→ Satu currency hanya boleh punya satu data kurs per tanggal

### Seeding Data Demo (Opsional)

Untuk menambahkan data kurs demo:

```bash
php artisan db:seed --class=ExchangeRateSeeder
```

Data demo yang ditambahkan:
- **USD: 16.250**
- **EUR: 18.950**
- **SGD: 12.700**

---

## 🚀 Menjalankan Aplikasi

### Opsi 1: Menggunakan PHP Built-in Server (Recommended)

```bash
php artisan serve
```

Output:

```
Laravel development server started: http://127.0.0.1:8000
```

**Akses aplikasi di:** `http://localhost:8000/exchange-rates`

### Opsi 2: Menggunakan Apache/XAMPP

Jika sudah setup virtual host atau di folder htdocs:

```
http://localhost/technical-practical-test/public
```

atau

```
http://localhost/technical-practical-test/public/exchange-rates
```

### Fitur Aplikasi

1. **Dashboard Exchange Rates** - Lihat kurs terbaru per currency
2. **Tombol "Get Latest Rate"** - Ambil kurs terbaru dari Frankfurter API
3. **Tombol "Sync to ERP"** - Sinkronisasi ke Mock ERP API
4. **History Page** - Lihat semua history kurs dengan filter by currency & date
5. **Pagination** - History menampilkan 15 records per halaman

---

## 🌐 API yang Digunakan

### 1. Frankfurter API (External)

Digunakan untuk mengambil data kurs real-time.

**Informasi:**
- **URL:** `https://api.frankfurter.dev/v2`
- **Tidak memerlukan API Key** - Bisa langsung diakses
- **Base Currency:** Mendukung IDR (Indonesian Rupiah)
- **Mata uang yang diambil:** USD, EUR, SGD

**Contoh Request:**

```bash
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

**Keuntungan menggunakan Frankfurter:**
- ✅ Tidak butuh registrasi atau API Key
- ✅ Stabil dan reliable
- ✅ Mendukung base currency apapun
- ✅ Rate limit cukup untuk development
- ✅ Response format clean dan simple

### 2. Mock ERP API (Internal)

Aplikasi sendiri menyediakan Mock ERP API untuk simulasi sinkronisasi.

**Endpoint:**

```
POST /api/mock-erp/exchange-rate
```

**Request Body:**

```json
{
  "currency": "USD",
  "rate": 16250.0,
  "date": "2026-08-14"
}
```

**Response Success:**

```json
{
  "success": true,
  "message": "Rate synchronized successfully"
}
```

**Response Failure (dengan query parameter ?simulate_failure=1):**

```json
{
  "success": false,
  "message": "ERP connection failed"
}
```

### 3. Application REST API

Aplikasi menyediakan REST API untuk integrasi:

#### Get Latest Rates

```bash
GET /api/exchange-rates
```

Response:

```json
{
  "success": true,
  "message": "Latest exchange rates retrieved successfully.",
  "data": [
    {
      "id": 1,
      "currency": "USD",
      "rate": "16250.000000",
      "rate_date": "2026-08-14",
      "erp_status": "NOT_SYNCED"
    }
  ]
}
```

#### Get History dengan Filter

```bash
GET /api/exchange-rates/history?currency=USD&date=2026-08-14
```

#### Fetch Latest from Provider

```bash
POST /api/exchange-rates/fetch
```

#### Sync Rate to ERP

```bash
POST /api/exchange-rates/1/sync
```

#### Coba dengan cURL

```bash
# Ambil latest rates
curl -X GET http://localhost:8000/api/exchange-rates

# Fetch dari Frankfurter
curl -X POST http://localhost:8000/api/exchange-rates/fetch

# Sync rate ke ERP (ganti ID sesuai kebutuhan)
curl -X POST http://localhost:8000/api/exchange-rates/1/sync
```

---

## 🧪 Cara Menjalankan Testing

### Jalankan Semua Tests

```bash
php artisan test
```

### Expected Output

```
Tests:    11 PASSED (36 assertions)
Duration: 2.31s
```

### Apa yang Ditest

✅ Database operations (save, unique constraint)  
✅ External API integration (success & failure)  
✅ REST API endpoints  
✅ ERP synchronization (success & failure)  
✅ Retry mechanism untuk failed rates  
✅ Mock ERP API responses  
✅ Input validation  
✅ HTTP status codes  

### Jalankan Test Spesifik

```bash
# Hanya jalankan test tertentu
php artisan test tests/Feature/ExchangeRateApiTest.php

# Jalankan test dengan pattern
php artisan test --filter test_exchange_rate_can_be_saved

# Verbose output
php artisan test --verbose
```

### Troubleshooting Tests

Jika ada test yang gagal:

```bash
# Pastikan database migration sudah dijalankan
php artisan migrate

# Jalankan ulang tests
php artisan test
```

---

## 📁 Struktur Folder Penting

```
technical-practical-test/
├── app/
│   ├── Models/
│   │   └── ExchangeRate.php ........... Data model
│   ├── Services/
│   │   ├── ExchangeRateService.php ... API integration
│   │   └── ErpSyncService.php ....... ERP sync
│   └── Http/Controllers/
│       ├── ExchangeRateController.php . Web pages
│       ├── ExchangeRateApiController.php API endpoints
│       └── MockErpController.php ..... ERP simulator
│
├── database/
│   ├── migrations/
│   │   └── 2026_08_14_*.php ......... Database schema
│   └── seeders/
│       └── ExchangeRateSeeder.php ... Demo data
│
├── resources/views/exchange-rates/
│   ├── index.blade.php ............. Dashboard
│   └── history.blade.php .......... History page
│
├── public/
│   ├── css/exchange-rates.css ..... Styling
│   └── js/exchange-rates.js ...... Vanilla JavaScript
│
├── routes/
│   ├── api.php .................. REST API routes
│   └── web.php ................. Web routes
│
├── tests/Feature/
│   └── ExchangeRateApiTest.php ... Unit & integration tests
│
├── storage/logs/ ............... Log files
├── .env ........................ Configuration file
├── .env.example ................ Template
├── composer.json ............... Dependencies
└── README_SETUP.md ............ This file
```

---

## 🐛 Troubleshooting

### Error: "No such file or directory"

```
php artisan migrate
```

**Solusi:** Database belum ada atau migration belum dijalankan. Buat database terlebih dahulu:

```bash
mysql -u root -p
mysql> CREATE DATABASE test_programmer;
```

### Error: "No application encryption key"

```
php artisan key:generate
```

### Error: "Connection refused" pada External API

**Solusi:** Pastikan internet terhubung. Frankfurter API memerlukan koneksi internet.

### Tests Gagal

```bash
php artisan migrate
php artisan test
```

---

## ✅ Checklist Setup

Sebelum aplikasi siap digunakan, pastikan:

- ✅ PHP & MySQL sudah terinstall
- ✅ Composer dependencies sudah diinstall (`composer install`)
- ✅ `.env` file sudah dicopy dari `.env.example`
- ✅ `APP_KEY` sudah di-generate (`php artisan key:generate`)
- ✅ Database sudah dibuat (`CREATE DATABASE test_programmer`)
- ✅ Database migration sudah dijalankan (`php artisan migrate`)
- ✅ Aplikasi bisa dijalankan (`php artisan serve`)
- ✅ Tests semua passing (`php artisan test`)

---

## 📝 Quick Reference

### Command Paling Sering Digunakan

```bash
# Install dependencies
composer install

# Generate APP_KEY
php artisan key:generate

# Migrate database
php artisan migrate

# Seed demo data
php artisan db:seed --class=ExchangeRateSeeder

# Jalankan aplikasi
php artisan serve

# Jalankan tests
php artisan test

# View logs
tail -f storage/logs/laravel.log

# Akses tinker (REPL)
php artisan tinker
```

### URL Penting

```
Dashboard:    http://localhost:8000/exchange-rates
History:      http://localhost:8000/exchange-rates/history
API Latest:   http://localhost:8000/api/exchange-rates
API History:  http://localhost:8000/api/exchange-rates/history
```

---

## 📚 Dokumentasi Lengkap

Untuk informasi lebih detail, lihat:

- **TECHNICAL_DOCUMENTATION.md** - Dokumentasi teknis mendalam
- **REQUIREMENT_TRACEABILITY.md** - Pemetaan ke PDF requirement
- **FINAL_STATUS_REPORT.md** - Status keseluruhan project
- **PHASE_COMPLETION_REVIEW.md** - Review setiap phase
- **VERIFICATION_CHECKLIST.md** - Checklist verifikasi

---

## 🎯 Apa Selanjutnya?

1. **Install aplikasi** sesuai langkah di atas
2. **Jalankan aplikasi** dengan `php artisan serve`
3. **Buka browser** di `http://localhost:8000/exchange-rates`
4. **Klik "Get Latest Rate"** untuk mengambil kurs terbaru
5. **Klik "Sync to ERP"** untuk mengirim ke ERP
6. **Jalankan tests** dengan `php artisan test` untuk memastikan semuanya bekerja

---

**Good luck! 🚀**
