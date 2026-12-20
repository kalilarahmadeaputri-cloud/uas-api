# Daftar Endpoint

Alamat dasar: `/UAS_API_soal/api/index.php?route=...`

| Metode | Alamat | Fungsi |
|---|---|---|
| POST | `/api/index.php?route=login` | Masuk dengan nama pengguna dan kata sandi |
| POST | `/api/index.php?route=logout` | Keluar |
| GET | `/api/index.php?route=auth/me` | Mengecek sesi petugas |
| GET | `/api/index.php?route=customers&search=budi` | Menampilkan atau mencari pelanggan |
| POST | `/api/index.php?route=customers` | Menambah pelanggan |
| GET | `/api/index.php?route=customers/1/history` | Menampilkan riwayat pelanggan |
| GET | `/api/index.php?route=orders` | Menampilkan antrean kerja aktif |
| POST | `/api/index.php?route=orders` | Membuat pesanan |
| PATCH | `/api/index.php?route=orders/1/status` | Mengubah status pesanan |
| PATCH | `/api/index.php?route=orders/1/category` | Mengubah kategori AI |
| GET | `/api/index.php?route=dashboard` | Ringkasan pesanan aktif |
| POST | `/api/index.php?route=ai/classify` | Mengklasifikasi catatan via OmniRoute |

## Contoh

### POST customers

Permintaan:

```json
{"name":"Budi","phone":"081234567890","address":"Jl. Kampus"}
```

Jawaban `201`:

```json
{"success":true,"message":"Pelanggan dibuat","data":{"id":2}}
```

### POST orders

Permintaan:

```json
{"customer_id":1,"weight":3.5,"package":"kilat","notes":"Kemeja putih kena kopi, jangan dicampur","category":"noda","ai_suggestion":"Cuci terpisah dan gunakan penanganan noda lembut"}
```

Jawaban `201`:

```json
{"success":true,"message":"Pesanan dibuat","data":{"id":1}}
```

### PATCH orders/1/status

Permintaan:

```json
{"status":"siap"}
```

Jawaban `200`:

```json
{"success":true,"message":"Status diperbarui","data":{"id":1,"status":"siap"}}
```

### POST ai/classify

Permintaan:

```json
{"notes":"Kemeja putih kena kopi. Ada batik baru yang lunturan, jangan dicampur."}
```

Jawaban `200`:

```json
{
  "success":true,
  "data":{
    "category":"rawan_luntur",
    "suggestion":"Pisahkan putih dan batik; gunakan penanganan lembut."
  }
}
```

Jawaban AI gagal atau belum dikonfigurasi:

```json
{"success":false,"message":"Fitur AI belum dikonfigurasi di server. Data tetap dapat diisi manual."}
```
