# Data Barang API

REST API untuk aplikasi **Data Barang**: login dengan JWT dan CRUD data barang (kode, nama, harga, stok).
Dibuat dengan Laravel 12 dan [php-open-source-saver/jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth).

Frontend-nya ada di repo [data-barang-react](https://github.com/awaykeren/data-barang-react).

## Kebutuhan

- PHP 8.2 atau lebih baru
- Composer
- MySQL atau MariaDB

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Buat database kosong (misalnya `data_barang`), lalu sesuaikan bagian `DB_*` di `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=data_barang
DB_USERNAME=root
DB_PASSWORD=
```

Buat tabel dan isi data contoh:

```bash
php artisan migrate --seed
```

Jalankan server:

```bash
php artisan serve
```

API bisa diakses di `http://localhost:8000/api`.

## Akun contoh

| Email | Password |
|---|---|
| `admin@example.com` | `password` |

Seeder juga mengisi 3 barang contoh (BRG001 sampai BRG003).

## Endpoint

Semua endpoint selain login butuh header `Authorization: Bearer <access_token>`.

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/login` | Login dengan `email` dan `password`. Mengembalikan `access_token` dan `user` |
| GET | `/api/auth/me` | Data pengguna yang sedang login |
| POST | `/api/auth/logout` | Logout, token tidak bisa dipakai lagi |
| POST | `/api/auth/refresh` | Minta token baru |
| GET | `/api/barang` | Daftar barang |
| GET | `/api/barang/{id}` | Detail barang |
| POST | `/api/barang` | Tambah barang |
| PUT | `/api/barang/{id}` | Ubah barang |
| DELETE | `/api/barang/{id}` | Hapus barang |

Isi body untuk tambah dan ubah barang:

```json
{
  "kode": "BRG004",
  "nama": "Flashdisk 64 GB",
  "harga": 95000,
  "stok": 20
}
```

Aturan validasi: `kode` wajib dan unik (maks. 20 karakter), `nama` wajib (maks. 100 karakter), `harga` angka minimal 0, `stok` bilangan bulat minimal 0.

Semua error dikembalikan dalam format JSON: 401 kalau token tidak ada atau tidak valid, 404 kalau data tidak ditemukan, dan 422 kalau validasi gagal.

## Struktur kode

```
app/Http/Controllers/Api/AuthController.php    login, me, logout, refresh
app/Http/Controllers/Api/BarangController.php  CRUD barang
app/Models/Barang.php
app/Models/User.php                            implements JWTSubject
config/auth.php                                guard "api" dengan driver jwt
routes/api.php
database/migrations/..._create_barangs_table.php
database/seeders/BarangSeeder.php
```
