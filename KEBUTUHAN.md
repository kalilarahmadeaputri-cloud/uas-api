# Daftar Kebutuhan - Studi Kasus Laundry

| ID | Kebutuhan | Keputusan |
|---|---|---|
| K01 | Terdapat nama pengguna dan kata sandi untuk empat karyawan | Dibuat |
| K02 | Pelanggan memiliki nama, nomor HP, dan alamat | Dibuat |
| K03 | Nomor HP digunakan sebagai identitas unik pelanggan | Dibuat |
| K04 | Nama atau nomor HP digunakan untuk mencari pelanggan | Dibuat |
| K05 | Pesanan mencatat pelanggan, berat, paket, status, dan catatan cucian | Dibuat |
| K06 | Paket tersedia sebagai reguler atau kilat | Dibuat |
| K07 | Pesanan kilat berada paling atas pada daftar kerja | Dibuat |
| K08 | Pesanan reguler diurutkan berdasarkan waktu masuk | Dibuat |
| K09 | Pesanan dengan status diambil atau batal tidak tampil pada daftar kerja | Dibuat |
| K10 | Status dapat berubah: diterima, dicuci, disetrika, siap, diambil, atau batal | Dibuat |
| K11 | Pembatalan pesanan ditandai status batal | Dibuat |
| K12 | AI membaca catatan dan mengklasifikasikan biasa, noda, atau rawan luntur | Dibuat |
| K13 | AI memberi saran penanganan pendek dan tidak menjanjikan noda pasti hilang | Dibuat |
| K14 | Petugas dapat mengganti kategori hasil AI | Dibuat |
| K15 | Pesanan tetap dapat disimpan dan kategori dipilih manual bila AI gagal atau lambat | Dibuat |
| K16 | Membuka riwayat pesanan setiap pelanggan | Dibuat |
| K17 | Notifikasi WhatsApp/SMS | Tidak dibuat; tidak disepakati karena tidak ada proses atau kredensial |
| K18 | Peta posisi kurir atau fitur pelacakan pengantar | Tidak dibuat; keputusan akhir menyatakan tidak perlu |
| K19 | Poin member sepuluh kali cuci gratis sekali | Tidak dibuat; ditolak karena margin tipis |

## Aturan bisnis

- Satu nomor HP hanya boleh dimiliki satu pelanggan.
- Pelanggan dapat dicari berdasarkan nama atau nomor HP.
- Pesanan kilat diprioritaskan dalam daftar kerja, diikuti urutan waktu masuk.
- Status diambil dan batal tidak masuk daftar kerja aktif.
- Kategori AI hanya rekomendasi dan dapat diubah petugas.
