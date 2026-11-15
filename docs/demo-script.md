# Skenario latihan demo

Latih dua kali sebelum presentasi. Seluruhnya berjalan di localhost.

## Persiapan

```bash
docker compose up -d
docker compose exec backend php artisan migrate:fresh --seed
docker compose exec backend php artisan db:seed --class=DemoSeeder
```

Keadaan awal dari DemoSeeder: **Budi** meminjam *Laskar Pelangi* dan sudah terlambat 3 hari,
**Sari** punya pesanan yang batas ambilnya sudah lewat, **Dewi** punya denda terlambat Rp2.000 yang belum dibayar.
Untuk mengulang dari awal, jalankan tiga perintah di atas lagi.

## Alur

1. **Katalog publik.** Buka katalog tanpa login: cari judul, saring jenis, lihat label stok dan "Tidak diterbitkan lagi".
2. **Hak akses.** Login sebagai anggota lalu buka halaman panel: dialihkan ke halaman 403. Tanpa login: dialihkan ke login.
3. **Pemesanan ditolak (denda).** Login sebagai Dewi, pesan sebuah buku: ditolak karena ada denda belum dibayar.
4. **Pembayaran denda.** Login sebagai petugas, buka Peminjaman, pilih transaksi Dewi, *Terima pembayaran*. Dewi memesan lagi: berhasil.
5. **Pemesanan berhasil.** Login sebagai Budi, pesan satu buku lain. Perhatikan batas ambil (pukul 22.00 pada hari ke-2) dan stok yang berkurang.
6. **Penyerahan.** Petugas menekan *Serahkan* pada pesanan Budi. Status menjadi dipinjam, jatuh tempo 7 hari.
7. **Penyerahan setelah batas ambil.** Petugas mencoba menyerahkan pesanan Sari: ditolak (batas ambil lewat).
8. **Kadaluarsa otomatis.**
   ```bash
   docker compose exec backend php artisan reservations:expire
   ```
   Mencetak `1 reservations expired.`; pesanan Sari menjadi kadaluarsa dan stok kembali.
   Untuk memperagakan penjadwalan: `docker compose --profile scheduler up -d scheduler`.
9. **Pengembalian terlambat (buku baik).** Petugas mengembalikan *Laskar Pelangi* milik Budi dengan kondisi baik: denda terlambat 3 hari = Rp3.000. Bayar, lalu transaksi selesai.
10. **Buku hilang, denda berjalan (Fase 2).** Pada pinjaman lain, kembalikan dengan kondisi *hilang*. Buku belum selesai: denda hilang Rp200.000 tercatat dan denda terlambat terus bertambah per hari (`running_late_fine`).
11. **Buku pengganti (Fase 2).** *Terima buku pengganti*: denda hilang dihapus, denda terlambat tetap dibayar, stok bertambah satu. Pada judul yang tidak diterbitkan lagi, tombol ini ditolak dan hanya pembayaran yang tersedia.
12. **Koreksi kondisi oleh admin.** Login sebagai admin, koreksi kondisi buku sebelum denda dibayar. Petugas mencoba hal yang sama: ditolak.
13. **Pengaturan.** Admin mengubah tarif denda per hari. Denda lama tidak berubah, denda baru memakai tarif baru.
14. **Responsif.** Tampilkan pada lebar 375, 768, dan 1280 px.

## Bila ada yang macet

- Data berantakan: ulangi bagian Persiapan.
- Waktu perlu dimajukan: `docker compose exec backend php artisan tinker`, lalu ubah `pickup_deadline` atau `due_date` pada transaksi terkait.
- Ada yang tidak jalan: `docker compose exec backend composer doctor`.
