# Daftar Endpoint

Alamat dasar: `/UAS_API_soal/api/index.php?route=...`

| Metode | Alamat | Fungsi |
|---|---|---|
| GET | `/api/index.php?route=services` | Menampilkan layanan |
| POST | `/api/index.php?route=services` | Menambah layanan |
| GET | `/api/index.php?route=customers&search=budi` | Menampilkan/mencari pelanggan |
| POST | `/api/index.php?route=customers` | Menambah pelanggan |
| GET | `/api/index.php?route=orders` | Menampilkan semua pesanan |
| GET | `/api/index.php?route=orders&status=siap` | Memfilter pesanan |
| POST | `/api/index.php?route=orders` | Membuat pesanan dan menghitung total |
| PATCH | `/api/index.php?route=orders/1/status` | Mengubah status pesanan |
| GET | `/api/index.php?route=dashboard` | Ringkasan dashboard |
| POST | `/api/index.php?route=ai/suggest` | Meminta saran AI OmniRoute |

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
{"customer_id":1,"service_id":1,"weight":3.5,"notes":"Pisahkan pakaian putih","ai_suggestion":"Gunakan cuci lembut"}
```

Jawaban `201`:

```json
{"success":true,"message":"Pesanan dibuat","data":{"id":1,"total_price":24500}}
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

### POST ai/suggest

Permintaan:

```json
{"service":"Cuci Kiloan","basis":"3.5 kg","notes":"Ada saputangan putih"}
```

Jawaban `200`:

```json
{
  "success":true,
  "data":{
    "catatan_cuci":"Pisahkan pakaian putih dan gunakan deterjen lembut.",
    "estimasi_waktu":"Paling lama 2 hari.",
    "tips_pelanggan":"Simpan struk dan ambil sesuai jadwal."
  }
}
```

Jawaban AI gagal atau belum dikonfigurasi:

```json
{"success":false,"message":"Fitur AI belum dikonfigurasi di server. Data tetap dapat diisi manual."}
```
