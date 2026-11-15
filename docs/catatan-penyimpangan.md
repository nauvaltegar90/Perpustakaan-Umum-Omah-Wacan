# Catatan penyimpangan dan tambahan terhadap Modul

Hal yang dikerjakan di back-end tetapi tidak dirinci di Modul, atau berbeda dari rancangannya.
Jenis "tambahan aman" sudah boleh dipakai front-end (Modul 18.2). Yang menyentuh kontrak ditandai **Kontrak**.

| # | Hal | Rincian | Dampak ke front-end |
|---|---|---|---|
| 1 | Balasan DELETE | Mengembalikan 200 `{"message":"Data berhasil dihapus."}` | **Kontrak**: jangan mengandalkan 204 |
| 2 | Pesan galat kata sandi | Redaksi per aturan (minimal 8 karakter, huruf, angka, konfirmasi) | Tampilkan `message` apa adanya |
| 3 | Galat 403 dan 404 umum | Seragam: "Anda tidak memiliki akses ke fitur ini." dan "Data tidak ditemukan." Pemilik lain dijawab 404 lewat LoanPolicy | Tidak ada |
| 4 | `correctCondition(LoanItem, string, User $admin)` | Parameter admin ditambahkan agar koreksi tercatat di log (K-28) | Tidak ada |
| 5 | `replace(LoanItem, User $staff)` | Staf hanya dicatat di log; `received_by` pada item tetap petugas penerima pengembalian | Tidak ada |
| 6 | Log | `BusinessRuleException` tidak dilaporkan ke `laravel.log` (galat bisnis bukan bug) | Tidak ada |
| 7 | `running_late_fine` | Hanya terisi untuk buku rusak atau hilang yang sudah dikembalikan dan belum selesai (BR-27). Buku yang belum dikembalikan bernilai 0 | Pakai `is_late` untuk keterlambatan buku yang belum kembali |
| 8 | Transaksi berisi buku belum selesai | Tetap `borrowed` (dan `is_late` tetap `true`) sampai semua buku selesai (BR-18); kuota anggota ikut terpakai | Label "Menunggu penyelesaian" pada buku rusak atau hilang |
| 9 | `syncLoanStatus` | Saat admin mengoreksi kondisi, transaksi `returned` dibuka lagi menjadi `borrowed` bila ada buku yang belum selesai, dan ditutup lagi bila semuanya selesai | Tidak ada |
| 10 | Server pengembangan | `php -S` menggantikan `artisan serve` di `compose.yaml`, dan `dns` ditambahkan pada layanan | Tidak ada |
| 11 | CI | Langkah database memakai `migrate:fresh --seed` (lebih ketat dari `migrate` di Modul 18.5) agar seeder ikut teruji di MariaDB. Versi MariaDB 11.4 bersifat sementara sampai V-02 dikonfirmasi. Job `frontend` dilewati selama `frontend/package.json` belum ada | Tidak ada |
| 12 | Database uji | `phpunit.xml` memaksa `DB_DATABASE=omah_wacan_test` agar tes tidak menyentuh database pengembangan | Tidak ada |
| 13 | Belum diuji | BR-38 pada permintaan serentak sungguhan (hanya diuji berurutan); S-21 dan S-16f ada di sisi front-end | Tidak ada |
| 14 | Tipe kolom pada ERD | ERD Lampiran A.1 menulis `datetime` untuk tanggal pinjam, jatuh tempo, selesai, kembali, dan diselesaikan, serta `decimal` untuk denda. Database memakai `date` dan `int unsigned` (nominal rupiah bulat). `docs/erd.md` mengikuti database | Tidak ada |
