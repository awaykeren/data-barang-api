# Data Barang API

REST API untuk aplikasi **Data Barang**: login JWT, data barang dan kategori, upload foto, transaksi barang masuk/keluar, role admin dan staf, serta ringkasan dashboard.
Dibuat dengan Laravel 12 dan [php-open-source-saver/jwt-auth](https://github.com/PHP-Open-Source-Saver/jwt-auth).

Frontend-nya ada di repo [data-barang-react](https://github.com/awaykeren/data-barang-react).

## Kebutuhan

- PHP 8.2 atau lebih baru, dengan ekstensi `gd` atau `fileinfo` untuk validasi gambar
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

Buat tabel, isi data contoh, dan buka akses folder foto:

```bash
php artisan migrate --seed
php artisan storage:link
```

Jalankan server:

```bash
php artisan serve
```

API bisa diakses di `http://localhost:8000/api`. Kalau port-nya lain, sesuaikan `APP_URL` di `.env` supaya alamat foto (`foto_url`) benar.

## Akun contoh

| Email | Password | Role |
|---|---|---|
| `admin@example.com` | `password` | admin: boleh semua |
| `staf@example.com` | `password` | staf: melihat data dan mencatat transaksi |

Seeder juga mengisi 4 kategori, 25 barang, dan contoh transaksi 14 hari terakhir.

## Endpoint

Semua endpoint selain login dan refresh butuh header `Authorization: Bearer <access_token>`.

### Autentikasi

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/auth/login` | Login dengan `email` dan `password`. Mengembalikan `access_token` dan `user` (termasuk `role`) |
| POST | `/api/auth/refresh` | Tukar token lama (boleh sudah kedaluwarsa) dengan token baru |
| GET | `/api/auth/me` | Data pengguna yang sedang login |
| POST | `/api/auth/logout` | Logout, token tidak bisa dipakai lagi |

Token berlaku 60 menit (`JWT_TTL`) dan bisa di-refresh sampai 2 minggu (`JWT_REFRESH_TTL`). Untuk mencoba refresh token, isi `JWT_TTL=1` di `.env`.

### Barang

| Method | Endpoint | Role | Keterangan |
|---|---|---|---|
| GET | `/api/barang` | semua | Daftar barang per halaman |
| GET | `/api/barang/{id}` | semua | Detail barang |
| POST | `/api/barang` | admin | Tambah barang |
| PUT | `/api/barang/{id}` | admin | Ubah barang (tanpa stok) |
| DELETE | `/api/barang/{id}` | admin | Hapus barang yang belum punya transaksi |

Parameter `GET /api/barang`:

| Parameter | Contoh | Keterangan |
|---|---|---|
| `search` | `mouse` | Cari di kode atau nama |
| `kategori_id` | `2` | Hanya kategori tertentu |
| `sort` | `harga` | `kode`, `nama`, `kategori` (nama kategori, tanpa kategori di bawah), `harga`, `stok`, atau `created_at` (bawaan) |
| `dir` | `asc` | `asc` atau `desc` (bawaan) |
| `page` | `2` | Nomor halaman |
| `per_page` | `10` | 1 sampai 100, bawaan 10 |

Respons daftar berisi `data` (array barang) dan `meta` (`current_page`, `last_page`, `per_page`, `total`, `from`, `to`).

Isi untuk tambah dan ubah barang:

| Field | Aturan |
|---|---|
| `kode` | wajib, unik, maks. 20 karakter |
| `nama` | wajib, maks. 100 karakter |
| `harga` | wajib, angka minimal 0 |
| `stok` | wajib saat tambah (stok awal), diabaikan saat ubah |
| `kategori_id` | boleh kosong |
| `foto` | boleh kosong, gambar jpg/png/webp maks. 2 MB |
| `hapus_foto` | `1` untuk menghapus foto saat ubah |

Kalau ada foto, kirim sebagai `multipart/form-data`. Untuk ubah barang dengan foto, kirim sebagai **POST** ke `/api/barang/{id}` dengan field `_method=PUT`, karena PHP tidak membaca file dari request PUT.

### Kategori

| Method | Endpoint | Role | Keterangan |
|---|---|---|---|
| GET | `/api/kategori` | semua | Semua kategori beserta `barang_count` |
| GET | `/api/kategori/{id}` | semua | Detail kategori |
| POST | `/api/kategori` | admin | Tambah kategori (`nama`) |
| PUT | `/api/kategori/{id}` | admin | Ubah kategori |
| DELETE | `/api/kategori/{id}` | admin | Hapus kategori. Barangnya tetap ada, menjadi tanpa kategori |

### Transaksi barang masuk/keluar

| Method | Endpoint | Role | Keterangan |
|---|---|---|---|
| GET | `/api/transaksi` | semua | Riwayat transaksi. Parameter: `jenis`, `barang_id`, `page`, `per_page` |
| POST | `/api/transaksi` | semua | Catat transaksi: `barang_id`, `jenis` (`masuk`/`keluar`), `jumlah`, `tanggal` (opsional, bawaan hari ini), `keterangan` (opsional) |

Stok barang berubah otomatis. Barang keluar yang melebihi stok ditolak dengan status 422. Transaksi tidak bisa diubah atau dihapus. Kalau salah catat, buat transaksi kebalikannya.

### Dashboard

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/dashboard` | `ringkasan` (jumlah barang, total stok, nilai persediaan, stok menipis), `stok_menipis`, `barang_per_kategori`, `transaksi_7_hari`, `transaksi_terbaru` |

### Format error

Semua error dikembalikan dalam format JSON dengan pesan berbahasa Indonesia:

| Status | Arti |
|---|---|
| 401 | Token tidak ada, tidak valid, atau kedaluwarsa |
| 403 | Role tidak punya akses |
| 404 | Data tidak ditemukan |
| 422 | Validasi gagal. Detail per kolom ada di `errors` |

## Test

```bash
php artisan test
```

Test memakai SQLite di memori, jadi tidak menyentuh database utama.

## Struktur kode

```
app/Http/Controllers/Api/
  AuthController.php        login, me, logout, refresh
  BarangController.php      CRUD barang, cari, urut, pagination, foto
  KategoriController.php    CRUD kategori
  TransaksiController.php   riwayat dan pencatatan transaksi
  DashboardController.php   ringkasan dashboard
app/Http/Middleware/EnsureRole.php   middleware role:admin
app/Services/StokService.php         satu-satunya tempat stok diubah
app/Models/                          Barang, Kategori, Transaksi, User
lang/id/validation.php               pesan validasi bahasa Indonesia
routes/api.php
database/migrations/, database/seeders/
tests/Feature/
```

## Urutan materi

Setiap fitur dibuat di commit terpisah, jadi bisa dipelajari satu per satu dengan `git log`:

1. Cari barang
2. Pagination
3. Urutkan kolom
4. Pesan validasi bahasa Indonesia
5. Kategori barang (relasi antar tabel)
6. Upload foto
7. Refresh token
8. Role admin dan staf
9. Transaksi barang masuk/keluar
10. Dashboard ringkasan
