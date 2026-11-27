# SiPustaka API (Praktikum 11)

REST API perpustakaan kampus: kelola **buku** (dengan sampul opsional) dan **peminjaman**.
Laravel 13 + Laravel Sanctum (token), database MySQL `db_sipustaka`.

> Ganti nama folder `sipustaka_api_nim` menjadi `sipustaka_api_<NIM_ANDA>` sebelum dikumpulkan.

## 1. Menjalankan

Prasyarat: **PHP 8.4+**, Composer, MySQL (XAMPP/Laragon), Postman.
(Dependensi di `composer.lock` proyek contoh Anda mewajibkan PHP 8.4.1 ke atas.)

```bash
cd sipustaka_api_nim
composer install
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate
```

1. Buat database kosong bernama **db_sipustaka** (phpMyAdmin → New).
2. Jika MySQL Anda memakai password, isi `DB_PASSWORD` di `.env`.
3. Lanjutkan:

```bash
php artisan migrate
php artisan serve
```

API aktif di `http://localhost:8000/api`.

## 2. Endpoint

| Method | URL | Login? | Keterangan |
|---|---|---|---|
| POST | `/api/auth/register` | tidak | name, email, password (min 8). Email ganda → 409 |
| POST | `/api/auth/login` | tidak | mengembalikan `access_token` (Bearer) |
| GET | `/api/auth/me` | **ya** | data user pemilik token |
| POST | `/api/auth/logout` | **ya** | token dihapus |
| GET | `/api/books` | tidak | semua buku |
| GET | `/api/books/{id}` | tidak | detail buku |
| GET | `/api/books/{id}/cover` | tidak | menampilkan gambar sampul (404 jika tidak ada) |
| POST | `/api/books` | **ya** | tambah buku, **form-data** (cover opsional) |
| PATCH | `/api/books/{id}` | **ya** | ubah buku. Tanpa file: JSON. Dengan file: lihat catatan di bawah |
| DELETE | `/api/books/{id}` | **ya** | hapus buku + file sampulnya |
| GET | `/api/loans` , `/api/loans/{id}` | **ya** | lihat peminjaman |
| POST | `/api/loans` | **ya** | `book_id`, `tanggal_pinjam` (YYYY-MM-DD), opsional `tanggal_kembali`, `status` |
| PATCH | `/api/loans/{id}` | **ya** | hanya pemilik, selain itu **403** |
| DELETE | `/api/loans/{id}` | **ya** | hanya pemilik, selain itu **403** |

Kolom buku: `judul`, `penulis`, `penerbit`, `tahun_terbit`, `stok`, `cover`.
Kolom peminjaman: `book_id`, `user_id` (otomatis dari token), `tanggal_pinjam`, `tanggal_kembali`, `status` (`Dipinjam` / `Dikembalikan`, default `Dipinjam`).

### Aturan penting
- **Validasi** memakai Form Request (`app/Http/Requests`); data kosong/salah (mis. `stok=abc`) → **422**.
- **Sampul**: opsional, maks 2 MB (`max:2048`), format jpg/jpeg/png, salah satu dilanggar → **422**.
  File disimpan **privat** di `storage/app/private/covers` (tidak bisa diakses lewat URL langsung),
  dibuka lewat `GET /api/books/{id}/cover`. Sampul lama dihapus saat diganti dan saat buku dihapus.
- **Mengubah buku + mengirim file**: PHP tidak membaca form-data pada request PATCH. Di Postman gunakan
  **POST** ke `/api/books/{id}` dengan tambahan field form-data `_method` = `PATCH`.
- Buku yang sudah punya riwayat peminjaman tidak bisa dihapus (**409**), agar tidak terjadi error foreign key.

## 3. Pengujian di Postman

1. Import `postman/SiPustaka.postman_collection.json` (Import → pilih file).
2. Pastikan variabel `base_url` = `http://localhost:8000/api`.
3. Jalankan request **berurutan dari folder 1 sampai 4** (token, `book_id`, `loan_id` tersimpan otomatis).
   Tiap request punya tab *Tests* yang menandai lulus/gagal status code.
4. Lima request upload memiliki field `cover` bertipe File: klik **Select Files** dan pilih gambar
   (OK: jpg/png < 2 MB; terlalu besar: gambar > 2 MB, mis. foto HP; salah format: file .pdf/.txt).

### Daftar tangkapan layar untuk laporan
Ambil screenshot request + response (status code terlihat):

1. Register, Login (token tampil), Logout, akses setelah logout (401)
2. GET `/books` tanpa login (200); POST `/books` tanpa login (401)
3. POST buku tanpa sampul (201) dan dengan sampul (201, ada `cover_url`)
4. POST buku `stok=abc` (422) dan data kosong (422)
5. **Upload**: sampul berhasil, sampul > 2 MB (422), format salah (422)
6. GET `/books/{id}/cover` menampilkan gambar (tab *Preview* / *Visualize*)
7. Ganti sampul (POST + `_method=PATCH`) lalu GET `/cover` menampilkan gambar baru;
   foto isi folder `storage/app/private/covers` sebelum & sesudah (file lama hilang)
8. Hapus buku → folder `covers` kosong; GET `/cover` → 404
9. Peminjaman: buat (201), lihat (200), ubah milik sendiri (200), hapus milik sendiri (200)
10. **403**: user B mengubah dan menghapus peminjaman milik user A
11. Peminjaman tanpa login (401)

## 4. Urutan membuat dari nol (jika ingin mengetik sendiri)

```bash
composer create-project laravel/laravel sipustaka_api_nim
cd sipustaka_api_nim
php artisan install:api                       # Sanctum + routes/api.php
# atur .env: DB_CONNECTION=mysql, DB_DATABASE=db_sipustaka
php artisan make:model Book -m                # lalu isi migrasi books
php artisan make:controller BookController
php artisan make:request StoreBookRequest
php artisan make:request UpdateBookRequest
php artisan make:model Loan -m                # lalu isi migrasi loans
php artisan make:controller LoanController
php artisan make:request StoreLoanRequest
php artisan make:request UpdateLoanRequest
php artisan make:controller AuthController    # + RegisterRequest, LoginRequest
php artisan make:migration add_cover_to_books_table --table=books
```

Tambahkan `HasApiTokens` pada model `User`, lalu isi route di `routes/api.php`
(publik vs `auth:sanctum`) dan `bootstrap/app.php` agar error `api/*` selalu berformat JSON.

## 5. Catatan
- Stok buku **tidak** berkurang otomatis saat dipinjam (soal tidak memintanya).
- `config/cors.php` pada proyek contoh diawali baris kosong sebelum `<?php`; itu sudah dihapus di sini.
  Baris kosong tersebut dapat membuat respons API rusak (status selalu 200 / "headers already sent")
  pada server tanpa output buffering.
