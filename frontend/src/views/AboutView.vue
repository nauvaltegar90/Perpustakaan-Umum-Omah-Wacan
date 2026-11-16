<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-9">
      <!-- Header Tentang -->
      <div
        class="p-4 p-md-5 mb-4 text-white"
        style="
          background-color: var(--ow-primary);
          border-radius: 12px;
          border-bottom: 4px solid var(--ow-accent);
        "
      >
        <span
          class="badge mb-2 px-3 py-1"
          style="background-color: rgba(255, 255, 255, 0.15); color: #fbf7ee"
        >
          Profil Perpustakaan
        </span>
        <h1 class="h2 text-white mb-2">Tentang Omah Wacan</h1>
        <p class="mb-0" style="color: rgba(255, 255, 255, 0.88)">
          <em>“Omah Wacan”</em> (bahasa Jawa: rumah baca) hadir sebagai ruang literasi terbuka bagi
          masyarakat untuk mencari, memesan, dan meminjam koleksi buku secara tertib dan transparan.
        </p>
      </div>

      <!-- 3 Kartu Layanan Utama -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
          <div class="ow-card p-4 h-100">
            <div class="fs-3 mb-2" style="color: var(--ow-primary)">
              <i class="bi bi-search"></i>
            </div>
            <h2 class="h6 mb-2">Katalog Real-Time</h2>
            <p class="small text-ow-muted mb-0">
              Telusuri seluruh koleksi buku berdasarkan judul, penulis, maupun kategori lengkap
              dengan informasi jumlah stok yang tersedia saat ini.
            </p>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="ow-card p-4 h-100">
            <div class="fs-3 mb-2" style="color: var(--ow-primary)">
              <i class="bi bi-bookmark-check"></i>
            </div>
            <h2 class="h6 mb-2">Pemesanan Daring</h2>
            <p class="small text-ow-muted mb-0">
              Anggota terdaftar dapat memesan hingga 3 judul buku berbeda dari rumah sebelum
              mengambilnya langsung di meja petugas.
            </p>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="ow-card p-4 h-100">
            <div class="fs-3 mb-2" style="color: var(--ow-primary)">
              <i class="bi bi-journal-text"></i>
            </div>
            <h2 class="h6 mb-2">Riwayat & Transparansi</h2>
            <p class="small text-ow-muted mb-0">
              Pantau sisa batas waktu pengambilan, tanggal jatuh tempo pinjaman, serta rincian denda
              keterlambatan kapan saja lewat akun anggota.
            </p>
          </div>
        </div>
      </div>

      <!-- Alur Layanan Perpustakaan -->
      <div class="ow-card p-4 mb-4">
        <h2 class="h5 mb-3" style="color: var(--ow-primary)">Alur Peminjaman di Omah Wacan</h2>
        <div class="row g-3 small">
          <div class="col-12 col-sm-6 col-md-3">
            <div
              class="p-3 rounded h-100"
              style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
            >
              <div class="fw-bold mb-1" style="color: var(--ow-primary)">1. Pesan Buku</div>
              <p class="text-ow-muted mb-0">
                Pilih buku yang tersedia di katalog web menggunakan akun anggota aktif.
              </p>
            </div>
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <div
              class="p-3 rounded h-100"
              style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
            >
              <div class="fw-bold mb-1" style="color: var(--ow-primary)">2. Ambil di Meja</div>
              <p class="text-ow-muted mb-0">
                Ambil fisik buku maksimal pukul 22.00 pada hari ke-2 setelah pemesanan.
              </p>
            </div>
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <div
              class="p-3 rounded h-100"
              style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
            >
              <div class="fw-bold mb-1" style="color: var(--ow-primary)">3. Masa Baca 7 Hari</div>
              <p class="text-ow-muted mb-0">
                Nikmati bacaan selama 7 hari sejak tanggal penyerahan oleh petugas.
              </p>
            </div>
          </div>
          <div class="col-12 col-sm-6 col-md-3">
            <div
              class="p-3 rounded h-100"
              style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
            >
              <div class="fw-bold mb-1" style="color: var(--ow-primary)">4. Kembalikan</div>
              <p class="text-ow-muted mb-0">
                Serahkan buku kembali ke meja petugas dalam kondisi baik tepat waktu.
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Informasi Keanggotaan -->
      <div
        class="ow-card p-4 d-flex justify-content-between align-items-center flex-wrap gap-3"
        style="border-left: 5px solid var(--ow-accent)"
      >
        <div>
          <h2 class="h6 mb-1">Ingin Bergabung Menjadi Anggota?</h2>
          <p class="small text-ow-muted mb-0">
            Datang langsung ke meja layanan petugas Omah Wacan dengan membawa kartu identitas.
            Pendaftaran gratis dan akun langsung aktif.
          </p>
        </div>
        <router-link to="/opening-hours" class="btn btn-ow-primary px-4">
          Lihat Jam Layanan
        </router-link>
      </div>
    </div>
  </div>
</template>
