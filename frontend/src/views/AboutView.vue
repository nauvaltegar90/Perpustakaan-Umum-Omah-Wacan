<script setup>
import { libraryContact, PENDING } from '@/utils/libraryContact'
</script>

<template>
  <div class="mx-auto" style="max-width: 720px">
    <h1 class="ow-page-title mb-3">Tentang Omah Wacan</h1>
    <p>
      Omah Wacan adalah perpustakaan umum yang melayani masyarakat dengan koleksi buku umum,
      pendidikan, referensi, dan akademik. Lewat sistem ini, anggota dapat mencari buku dan
      memesannya dari rumah, lalu mengambilnya di perpustakaan.
    </p>
    <p>
      Peminjaman, pengembalian, dan pembayaran denda dilayani langsung oleh petugas di meja layanan.
    </p>
    <h2 class="h5 mt-4">Layanan kami</h2>
    <ul>
      <li>Pendaftaran anggota secara daring</li>
      <li>Pencarian katalog buku secara daring</li>
      <li>Pemesanan buku oleh anggota</li>
      <li>Peminjaman dan pengembalian di meja petugas</li>
      <li>Pembayaran denda secara tunai di meja petugas</li>
    </ul>
    <h2 class="h5 mt-4">Kontak</h2>
    <ul class="list-unstyled">
      <li><strong>Alamat:</strong> {{ libraryContact.address ?? PENDING }}</li>
      <li><strong>Telepon:</strong> {{ libraryContact.phone ?? PENDING }}</li>
      <li><strong>WhatsApp:</strong> {{ libraryContact.whatsapp ?? PENDING }}</li>
      <li><strong>Email:</strong> {{ libraryContact.email ?? PENDING }}</li>
    </ul>
  </div>
</template>
