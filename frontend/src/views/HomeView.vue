<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { RouterLink } from 'vue-router'
import * as libraryInfo from '@/services/libraryInfoService'
import * as bookService from '@/services/bookService'
import { useAuthStore } from '@/stores/auth'
import BookCard from '@/components/BookCard.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import { formatRupiah } from '@/utils/formatRupiah'
import { libraryContact, PENDING } from '@/utils/libraryContact'

const auth = useAuthStore()
const info = ref(null)
const books = ref([])
const booksLoading = ref(true)
const booksFailed = ref(false)

const hhmm = (t) => String(t ?? '').slice(0, 5)
const dotted = (t) => hhmm(t).replace(':', '.')

onMounted(async () => {
  try {
    info.value = await libraryInfo.get()
  } catch {
    info.value = null
  }
})
onMounted(async () => {
  try {
    books.value = (await bookService.list({ sort: 'newest', per_page: 4 })).data ?? []
  } catch {
    booksFailed.value = true
  } finally {
    booksLoading.value = false
  }
})

// Status buka/tutup saat ini menurut jam Jakarta, diperbarui tiap menit.
const now = ref(Date.now())
let timer
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60000)))
onUnmounted(() => clearInterval(timer))
const jakartaTime = computed(() =>
  new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).format(now.value),
)
const isOpen = computed(() => {
  if (!info.value) return null
  const t = jakartaTime.value
  return t >= hhmm(info.value.opening_time) && t < hhmm(info.value.closing_time)
})

const contactRows = computed(() => [
  { label: 'Alamat', value: libraryContact.address },
  { label: 'Telepon', value: libraryContact.phone },
  { label: 'WhatsApp', value: libraryContact.whatsapp },
  { label: 'Email', value: libraryContact.email },
])
</script>

<template>
  <div class="ow-home">
    <!-- 1. Hero -->
    <section class="ow-hero" aria-labelledby="hero-title">
      <div class="ow-hero__text">
        <h1 id="hero-title" class="ow-hero__title">Omah Wacan</h1>
        <p class="ow-hero__sub">Perpustakaan umum</p>
        <p class="ow-hero__lede">
          <strong>Omah Wacan</strong> adalah sistem informasi perpustakaan umum yang memudahkan
          masyarakat dalam menjelajahi koleksi buku, mencari informasi ketersediaan, serta mengakses
          layanan perpustakaan secara praktis. Temukan bacaan yang sesuai dengan kebutuhan dan
          nikmati kemudahan layanan perpustakaan dalam satu platform.
        </p>
        <div class="ow-hero__actions">
          <RouterLink to="/catalog" class="btn ow-btn-paper">
            <i class="bi bi-search" aria-hidden="true"></i>Jelajahi Katalog
          </RouterLink>
          <template v-if="!auth.isLoggedIn">
            <RouterLink to="/daftar" class="btn ow-btn-line">Daftar Anggota</RouterLink>
            <RouterLink to="/login" class="btn ow-btn-line">Login</RouterLink>
          </template>
        </div>
      </div>

      <div v-if="info" class="ow-hero__today" role="status">
        <span class="ow-today__state" :class="isOpen ? 'is-open' : 'is-closed'">
          {{ isOpen ? 'Sedang buka' : 'Sedang tutup' }}
        </span>
        <strong class="ow-today__hours"
          >{{ dotted(info.opening_time) }}–{{ dotted(info.closing_time) }}</strong
        >
        <span class="ow-today__note">
          {{
            isOpen
              ? `Meja petugas melayani sampai ${dotted(info.closing_time)} WIB.`
              : `Buka lagi pukul ${dotted(info.opening_time)} WIB.`
          }}
        </span>
      </div>
    </section>

    <!-- 2. Informasi perpustakaan -->
    <section class="ow-info" aria-labelledby="info-title">
      <div class="ow-info__about">
        <h2 id="info-title" class="ow-h2">Tentang perpustakaan</h2>
        <p>
          Omah Wacan adalah perpustakaan umum dengan koleksi buku umum, pendidikan, referensi, dan
          akademik. Anggota memesan buku dari rumah, lalu mengambilnya di meja petugas.
          Peminjaman, pengembalian, dan pembayaran denda dilayani langsung oleh petugas.
        </p>
        <RouterLink to="/about">Selengkapnya tentang Omah Wacan</RouterLink>
      </div>
      <div class="ow-info__item">
        <h3 class="ow-h3"><i class="bi bi-clock" aria-hidden="true"></i>Jam operasional</h3>
        <template v-if="info">
          <p class="ow-info__big">{{ dotted(info.opening_time) }}–{{ dotted(info.closing_time) }}</p>
          <p class="ow-info__muted">Setiap hari, Senin sampai Minggu (WIB).</p>
        </template>
        <p v-else class="ow-info__muted">Jam buka belum bisa dimuat.</p>
        <RouterLink to="/opening-hours">Lihat jam buka</RouterLink>
      </div>
      <div class="ow-info__item">
        <h3 class="ow-h3"><i class="bi bi-geo-alt" aria-hidden="true"></i>Lokasi</h3>
        <p class="ow-info__place">{{ libraryContact.address ?? PENDING }}</p>
        <p class="ow-info__muted">Ambil dan kembalikan buku di meja petugas.</p>
      </div>
    </section>

    <!-- 3. Koleksi terbaru -->
    <section class="ow-section" aria-labelledby="books-title">
      <div class="ow-section__head">
        <div>
          <h2 id="books-title" class="ow-h2">Baru masuk koleksi</h2>
          <p class="ow-section__lede">Buku yang paling akhir ditambahkan ke perpustakaan.</p>
        </div>
        <RouterLink to="/catalog" class="btn btn-outline-primary">Lihat Semua Buku</RouterLink>
      </div>
      <LoadingSpinner v-if="booksLoading" />
      <p v-else-if="booksFailed" class="ow-info__muted">
        Koleksi belum bisa dimuat. <RouterLink to="/catalog">Buka katalog</RouterLink>
      </p>
      <p v-else-if="!books.length" class="ow-info__muted">Belum ada buku di katalog.</p>
      <div v-else class="ow-books">
        <BookCard
          v-for="b in books"
          :key="b.id"
          :book="b"
          :to="{ name: 'book-detail', params: { id: b.id } }"
        />
      </div>
    </section>

    <!-- 4. Informasi layanan -->
    <section class="ow-section" aria-labelledby="service-title">
      <h2 id="service-title" class="ow-h2">Cara memakai layanan</h2>
      <div class="ow-steps">
        <article class="ow-steps__col">
          <h3 class="ow-h3">Menjadi anggota</h3>
          <ol>
            <li>Isi formulir daftar. Akunmu langsung aktif.</li>
            <li>Siapkan kartu identitas atas nama sendiri: KTP, kartu pelajar/NISN, atau KIA.</li>
            <li>Tunjukkan kartu itu ke petugas saat meminjam buku pertama kali.</li>
          </ol>
          <RouterLink v-if="!auth.isLoggedIn" to="/daftar">Daftar sekarang</RouterLink>
        </article>
        <article class="ow-steps__col">
          <h3 class="ow-h3">Memesan buku</h3>
          <ol>
            <li>Cari buku di katalog dan pastikan masih tersedia.</li>
            <li>
              Tekan <strong>Pesan</strong>.
              <template v-if="info">
                Paling banyak {{ info.max_books }} buku dalam pesanan dan pinjaman yang berjalan.
              </template>
            </li>
            <li>
              Ambil di meja petugas
              <template v-if="info">dalam {{ info.pickup_days }} hari</template>. Pesanan yang tidak
              diambil sampai batasnya otomatis kedaluwarsa.
            </li>
          </ol>
        </article>
        <article class="ow-steps__col">
          <h3 class="ow-h3">Pinjam dan kembali</h3>
          <ol>
            <li>
              Buku dipinjam
              <template v-if="info">selama {{ info.loan_days }} hari</template> sejak diserahkan
              petugas.
            </li>
            <li>
              Kembalikan ke meja petugas sebelum batasnya.
              <template v-if="info">
                Terlambat didenda {{ formatRupiah(info.late_fine_per_day) }} per buku per hari.
              </template>
            </li>
            <li>Denda dibayar tunai di meja petugas. Selama ada denda, belum bisa memesan lagi.</li>
          </ol>
        </article>
      </div>
    </section>

    <!-- 5. Informasi tambahan -->
    <section class="ow-section ow-extra" aria-label="Informasi tambahan">
      <article class="ow-panel">
        <h2 class="ow-h2"><i class="bi bi-megaphone" aria-hidden="true"></i>Pengumuman</h2>
        <div class="ow-panel__empty">
          <p class="mb-1"><strong>Belum ada pengumuman.</strong></p>
          <p class="ow-info__muted mb-0">Kabar dari petugas perpustakaan akan tampil di sini.</p>
        </div>
      </article>
      <article class="ow-panel">
        <h2 class="ow-h2"><i class="bi bi-telephone" aria-hidden="true"></i>Kontak dan layanan</h2>
        <dl class="ow-contact">
          <template v-for="r in contactRows" :key="r.label">
            <dt>{{ r.label }}</dt>
            <dd :class="{ 'is-pending': !r.value }">{{ r.value ?? PENDING }}</dd>
          </template>
        </dl>
        <p class="ow-info__muted mb-0">
          Pertanyaan tentang pesanan atau denda bisa langsung ditanyakan ke meja petugas pada jam
          buka.
        </p>
      </article>
    </section>
  </div>
</template>

<style scoped>
/* ---------- Hero ---------- */
.ow-hero {
  position: relative;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 2.5rem;
  align-items: end;
  padding: clamp(2rem, 1.2rem + 3vw, 3.75rem);
  border-radius: 16px;
  color: #f1ede4;
  background-color: var(--ow-tarum-dark);
  overflow: hidden;
  isolation: isolate;
}
/* Motif kawung tipis: empat kelopak di setiap titik, warna soga yang sangat redup. */
.ow-hero::before {
  content: '';
  position: absolute;
  inset: 0;
  z-index: -1;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Cg fill='none' stroke='%23c79a6b' stroke-width='1.1'%3E%3Cellipse cx='28' cy='14' rx='7' ry='12'/%3E%3Cellipse cx='28' cy='42' rx='7' ry='12'/%3E%3Cellipse cx='14' cy='28' rx='12' ry='7'/%3E%3Cellipse cx='42' cy='28' rx='12' ry='7'/%3E%3Ccircle cx='28' cy='28' r='1.6' fill='%23c79a6b'/%3E%3C/g%3E%3C/svg%3E");
  background-size: 56px 56px;
  opacity: 0.13;
  -webkit-mask-image: linear-gradient(100deg, transparent 30%, #000 85%);
  mask-image: linear-gradient(100deg, transparent 30%, #000 85%);
}
.ow-hero__title {
  color: #fff;
  font-size: clamp(2.6rem, 1.6rem + 4.2vw, 4.75rem);
  line-height: 0.98;
  letter-spacing: -0.03em;
  margin: 0;
}
.ow-hero__sub {
  margin: 0.6rem 0 1.4rem;
  font-family: var(--ow-font-display);
  font-size: 1.15rem;
  color: #d9b48c;
}
.ow-hero__lede {
  max-width: 60ch;
  margin: 0 0 1.9rem;
  font-size: 1.05rem;
  line-height: 1.65;
  color: rgba(241, 237, 228, 0.86);
}
.ow-hero__lede strong {
  color: #fff;
}
.ow-hero__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.65rem;
}
.ow-btn-paper {
  background: var(--ow-paper);
  color: var(--ow-tarum-dark);
  border: 1px solid var(--ow-paper);
  padding-inline: 1.25rem;
}
.ow-btn-paper:hover {
  background: #fff;
  color: var(--ow-tarum-dark);
}
.ow-btn-line {
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.45);
  padding-inline: 1.1rem;
}
.ow-btn-line:hover {
  color: #fff;
  border-color: #fff;
  background: rgba(255, 255, 255, 0.08);
}
.ow-hero__today {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  min-width: 15rem;
  padding: 1.1rem 1.25rem;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.07);
  border: 1px solid rgba(255, 255, 255, 0.16);
}
.ow-today__state {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.875rem;
  font-weight: 600;
}
.ow-today__state::before {
  content: '';
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 50%;
  background: currentColor;
}
.ow-today__state.is-open {
  color: #8fd19e;
}
.ow-today__state.is-closed {
  color: #e9a091;
}
.ow-today__hours {
  font-family: var(--ow-font-display);
  font-size: 2rem;
  font-weight: 600;
  color: #fff;
  font-variant-numeric: lining-nums;
}
.ow-today__note {
  font-size: 0.85rem;
  color: rgba(241, 237, 228, 0.75);
  max-width: 22ch;
}

/* ---------- Umum ---------- */
.ow-h2 {
  font-size: clamp(1.4rem, 1.15rem + 0.9vw, 1.85rem);
  margin: 0 0 0.4rem;
  display: flex;
  align-items: center;
  gap: 0.55rem;
}
.ow-h2 .bi {
  font-size: 0.8em;
  color: var(--ow-soga);
}
.ow-h3 {
  font-family: var(--ow-font-ui);
  font-size: 1rem;
  font-weight: 700;
  letter-spacing: 0;
  margin: 0 0 0.6rem;
  display: flex;
  align-items: center;
  gap: 0.45rem;
}
.ow-h3 .bi {
  color: var(--ow-soga);
}
.ow-info__muted {
  color: var(--ow-ink-soft);
  font-size: 0.925rem;
}
.ow-section {
  margin-top: clamp(3rem, 2rem + 3vw, 4.5rem);
}
.ow-section__head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: end;
  gap: 1rem;
  margin-bottom: 1.5rem;
}
.ow-section__lede {
  margin: 0;
  color: var(--ow-ink-soft);
}

/* ---------- 2. Informasi ---------- */
.ow-info {
  display: grid;
  grid-template-columns: 1.6fr 1fr 1fr;
  margin-top: 2rem;
  border-block: 1px solid var(--ow-line);
}
.ow-info > * {
  padding: 1.75rem 1.75rem 1.75rem 0;
}
.ow-info > * + * {
  padding-left: 1.75rem;
  border-left: 1px solid var(--ow-line);
}
.ow-info__about p {
  max-width: 58ch;
  color: var(--ow-ink-soft);
}
.ow-info__big {
  font-family: var(--ow-font-display);
  font-size: 1.9rem;
  font-weight: 600;
  margin: 0;
  font-variant-numeric: lining-nums;
}
.ow-info__place {
  font-family: var(--ow-font-display);
  font-size: 1.25rem;
  font-weight: 600;
  margin: 0 0 0.25rem;
}

/* ---------- 3. Buku ---------- */
.ow-books {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1.5rem;
}

/* ---------- 4. Langkah ---------- */
.ow-steps {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.5rem;
  margin-top: 1.25rem;
}
.ow-steps__col {
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-top: 3px solid var(--ow-tarum);
  border-radius: 10px;
  padding: 1.4rem 1.4rem 1.25rem;
}
.ow-steps ol {
  list-style: none;
  counter-reset: step;
  padding: 0;
  margin: 0 0 0.75rem;
}
.ow-steps li {
  counter-increment: step;
  position: relative;
  padding-left: 2.25rem;
  margin-bottom: 0.85rem;
  font-size: 0.95rem;
  line-height: 1.5;
}
.ow-steps li::before {
  content: counter(step);
  position: absolute;
  left: 0;
  top: -0.05rem;
  width: 1.6rem;
  height: 1.6rem;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--ow-tarum);
  background: var(--ow-tarum-tint);
}

/* ---------- 5. Tambahan ---------- */
.ow-extra {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.5rem;
}
.ow-panel {
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 12px;
  padding: 1.5rem;
}
.ow-panel .ow-h2 {
  font-size: 1.35rem;
  margin-bottom: 1rem;
}
.ow-panel__empty {
  border: 1px dashed var(--ow-line);
  border-radius: 8px;
  padding: 1.75rem 1.25rem;
  text-align: center;
  background: var(--ow-paper);
}
.ow-contact {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 0.5rem 1.25rem;
  margin: 0 0 1rem;
}
.ow-contact dt {
  font-weight: 600;
  font-size: 0.925rem;
}
.ow-contact dd {
  margin: 0;
  font-size: 0.925rem;
}
.ow-contact dd.is-pending {
  color: var(--ow-ink-soft);
}

/* ---------- Responsif ---------- */
@media (max-width: 1199.98px) {
  .ow-books {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 991.98px) {
  .ow-hero {
    grid-template-columns: 1fr;
    align-items: start;
  }
  .ow-hero__today {
    min-width: 0;
    align-self: start;
  }
  .ow-info {
    grid-template-columns: 1fr 1fr;
  }
  .ow-info__about {
    grid-column: 1 / -1;
    border-bottom: 1px solid var(--ow-line);
  }
  .ow-info > :nth-child(2) {
    padding-left: 0;
    border-left: 0;
  }
  .ow-steps,
  .ow-extra {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 575.98px) {
  .ow-hero__actions .btn {
    flex: 1 1 auto;
  }
  .ow-info {
    grid-template-columns: 1fr;
  }
  .ow-info > * {
    padding: 1.25rem 0;
  }
  .ow-info > * + * {
    padding-left: 0;
    border-left: 0;
    border-top: 1px solid var(--ow-line);
  }
  .ow-info__about {
    border-bottom: 0;
  }
  .ow-books {
    gap: 1rem;
  }
}
</style>
