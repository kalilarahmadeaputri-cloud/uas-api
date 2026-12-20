# UAS Pemrograman API - Laundry

NIM: `25781011`  
Studi kasus: Laundry

## Menjalankan

1. Letakkan folder proyek di dalam `htdocs` XAMPP.
2. Buat database:
   - buka phpMyAdmin;
   - impor `database.sql`.
3. Salin `.env.example` menjadi `.env`, lalu isi database dan kredensial server.
4. Aktifkan ekstensi PHP `pdo_mysql` dan `curl`.
5. Buka `http://localhost/UAS_API_soal/soal.html` untuk halaman soal atau `http://localhost/UAS_API_soal/` untuk aplikasi.

Contoh konfigurasi `.env`:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=laundry_db
DB_USER=root
DB_PASS=
OMNI_API_KEY=isi_di_server_saja
OMNI_MODEL=nama_model_diberikan_di_zoom
OMNI_URL=https://omni.ib-center.com/v1/chat/completions
```

Jangan memasukkan API key ke JavaScript atau commit berkas `.env`.

## Akun demo

Gunakan salah satu akun berikut setelah database diimpor:

- `karyawan1` / `laundry123`
- `karyawan2` / `laundry123`
- `karyawan3` / `laundry123`
- `karyawan4` / `laundry123`

## Berkas utama

- `index.html`: antarmuka laundry
- `api/index.php`: endpoint PHP
- `db.php` dan `config.php`: koneksi serta konfigurasi
- `database.sql`: skema dan data awal
- `KEBUTUHAN.md`: daftar kebutuhan susunan sendiri
- `ENDPOINT.md`: dokumentasi endpoint beserta contoh
