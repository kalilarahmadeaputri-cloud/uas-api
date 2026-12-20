# Daftar Kebutuhan - Studi Kasus Laundry

| ID | Kebutuhan | Keputusan |
|---|---|---|
| K01 | Menyimpan pelanggan laundry beserta nama, nomor telepon, dan alamat | Dibuat |
| K02 | Menyimpan daftar layanan laundry beserta satuan dan harga | Dibuat |
| K03 | Membuat pesanan dari pelanggan dan layanan yang dipilih | Dibuat |
| K04 | Menghitung total otomatis berdasarkan berat atau jumlah | Dibuat |
| K05 | Melacak proses pesanan dari diterima sampai diambil | Dibuat |
| K06 | Menampilkan ringkasan jumlah pesanan | Dibuat |
| K07 | Meminta saran penanganan cucian kepada AI OmniRoute | Dibuat |
| K08 | Tetap dapat menyimpan pesanan jika AI gagal atau lambat | Dibuat |
| K09 | Memfilter pesanan berdasarkan status | Dibuat |
| K10 | Mengirim pemberitahuan otomatis melalui WhatsApp/SMS | Tidak dibuat; tidak ada persetujuan endpoint, kredensial, atau proses final dalam kebutuhan |
| K11 | Mengelola penggajian karyawan | Tidak dibuat; bukan kebutuhan inti pencatatan laundry |
| K12 | Menjual produk atau mencatat pengeluaran keuangan terperinci | Tidak dibuat; di luar alur penerimaan dan status cucian |

## Aturan bisnis

- Layanan kilogram dihitung dari berat x harga per kilogram.
- Layanan per pasang dihitung dari jumlah x harga per pasang.
- Status pesanan hanya dapat dipilih dari daftar status yang telah ditentukan.
- Saran AI bersifat bantu, diverifikasi bentuk JSON-nya, dan tidak menyimpan data ke pesanan sebelum pesanan disimpan secara manual.
