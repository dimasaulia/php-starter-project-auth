# Authentication System

A robust, stateless, secure, and highly observable Authentication Service built with PHP (Slim Framework).

## 🏗️ Project Structure
Sistem ini menggunakan arsitektur *Clean Architecture* yang berbasis fitur (*Feature-based*), dengan pemisahan sebagai berikut:
- **`app/common/`**: *Shared resources* lintas fitur (Database, Logger tersanitasi, Middleware, Responses, dan Translasi Utils).
- **`app/feature/auth/`**: Domain *Authentication*, berisi Controller, DTO (Validasi), dan Business Logic (Service).
- **`app/feature/user/`**: Domain *User*, berisi Controller dan interaksi *Database* via Repository.
- **`database/migrations/`**: File versi struktur database (Phinx).
- **`public/`**: Titik masuk (*Entry point*) aplikasi via `index.php`.

## 📚 Core Libraries
Berikut adalah pustaka utama yang menjalankan aplikasi ini beserta fungsinya:
- **Slim Framework (`slim/slim`)**: *Micro-framework* HTTP ringan berbasis standar *PSR-7* untuk *routing* yang sangat cepat.
- **Eloquent ORM (`illuminate/database`)**: *Query Builder* dan ORM standar-industri untuk PostgreSQL.
- **Phinx (`robmorgan/phinx`)**: Sistem manajemen *Database Migrations*.
- **Monolog (`monolog/monolog`)**: *Logger* terstruktur (format JSON) untuk pencatatan *observability* dan tracing ke Grafana/Loki.
- **PHP-JWT (`firebase/php-jwt`)**: Generator dan verifikator *stateless JWT token*.
- **Rakit Validation (`rakit/validation`)**: Pustaka validasi form data yang dipasang di layer DTO.
- **Dotenv (`vlucas/phpdotenv`)**: Manajemen variabel *environment* rahasia.
- **Ramsey UUID (`ramsey/uuid`)**: Generator ID *Universal Unique Identifier* (v4).

## 🗄️ Struktur Tabel (PostgreSQL)

**Tabel: `users`**
- `id` (UUID, Primary Key)
- `email` (String, Unique)
- `password` (Text, Bcrypt Hash)
- `name` (String, Nullable)
- `is_active` (Boolean)
- `created_at` / `updated_at` (Timestamp)

**Tabel: `rate_limits`**
- `id` (UUID, Primary Key)
- `key` (String, Indexed)
- `attempts` (Integer)
- `last_attempt_at` / `blocked_until` (Timestamp)

## 🔄 Flow Request
1. **Client Request** masuk melalui titik `public/index.php`.
2. **Global Middleware (`RequestTraceMiddleware`)**: Secara otomatis *generate* `request_id`, memulai *timer*, dan mencatat data request yang masuk secara rahasia (tersanitasi).
3. **Route/Auth Middleware (`AuthMiddleware`)**: Jika rute tersebut dilindungi (contoh: `/user/profile`), middleware akan mem-validasi *header* JWT Token, mem-parsing-nya, dan memasukkannya ke dalam memori *Request*.
4. **Controller**: Menerima request dan melempar isi JSON ke DTO.
5. **DTO (`LoginDto` / `RegisterDto`)**: Mengecek pakem validasi data dasar (misal: format email, panjang password min 6).
6. **Service (`AuthService`)**: Mengeksekusi *business logic* inti (hashing *Bcrypt*, verifikasi *password*, generasi *JWT*).
7. **Repository (`UserRepository`)**: Terkoneksi secara independen dengan PostgreSQL via *Eloquent Model*.
8. **ApiResponse**: Membungkus seluruh *output* ke format standar *JSON* (beserta terjemahan bahasa multi-bahasa).
9. **Global Middleware (Exit)**: Mencatat status kode *Outgoing Response*, *body*, dan durasi total proses eksekusi (ms).

## 🚨 Exception & Response Handling
- **Multi-language Support**: Segala respons API diterjemahkan secara otomatis berdasarkan HTTP Header `Accept-Language` (mendukung `id` dan `en`).
- **Generic Responses**: *Business Logic* dari layer Service melempar *Exception* berupa string terjemahan (misal: `throw new Exception("auth.invalid_credentials")`). Controller akan menangkap error ini dan mengubahnya menjadi pesan JSON manusiawi menggunakan `ApiResponse`.
- **Secure Error Logging**: Jika terjadi error sistem berat (misal: putus koneksi *Database* atau salah kueri SQL), aplikasi akan mencatat jejak detail panjang (*stack trace*) ke dalam `.logs/app.log` untuk kebutuhan *debugging*, **namun** secara cerdas hanya merespons HTTP `500 Internal Error` generik yang aman kepada klien.
- **Sanitization**: Segala string sensitif pada *request header/body* (seperti `password`, `token`) di-ubah secara paksa (direkayasa) menjadi `[REDACTED]` sebelum dituliskan ke memori log.

---

## 🚀 Cara Menjalankan Project

### 1. Persiapan Environment
Gandakan template variabel *environment* dan pastikan kredensial database sesuai dengan server PostgreSQL lokal Anda:
```bash
cp .env.example .env
```
*(Sesuaikan `DB_USERNAME`, `DB_PASSWORD`, dan `DB_DATABASE` pada file `.env` yang baru dibuat)*

### 2. Instalasi Dependensi
Pastikan Composer telah terinstal di perangkat Anda, lalu jalankan:
```bash
composer install
```

### 3. Migrasi Database
Jalankan skrip Phinx untuk otomatis menciptakan *skema/tabel* ke dalam database:
```bash
./vendor/bin/phinx migrate
```
*(Cek status migrasi dengan `./vendor/bin/phinx status`)*

### 4. Buat Default Role
Jalankan skrip Untuk membuat default role.
```bash
vendor/bin/phinx seed:run -s RoleSeeder
```

### 5. Buat Super Admin
Jalankan skrip untuk membuat super admin. Super Admin Di perlukan untuk login awal ke dalam website.
```bash
./bin/create_super_admin.php
```

### 6. Menyalakan Server
Gunakan *built-in web server* PHP untuk menjalankan API ini di port 8080:
```bash
php -S localhost:8080 -t public
```

### 7. Tes Cepat API
Buka terminal baru, dan jalankan perintah cURL ini untuk mencoba rute **Registrasi**:
```bash
curl -X POST http://localhost:8080/auth/register \
-H "Content-Type: application/json" \
-H "Accept-Language: id" \
-d '{"email": "tester@example.com", "password": "supersecretpassword123", "name": "Bapak Tester"}'
```
