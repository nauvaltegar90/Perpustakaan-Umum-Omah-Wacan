<script setup>
import { ref } from 'vue'
import PageHeader from '@/components/PageHeader.vue'
import KeyFigure from '@/components/KeyFigure.vue'
import LoanTimeline from '@/components/LoanTimeline.vue'
import { useUiStore } from '@/stores/ui'
import { formatRupiah } from '@/utils/formatRupiah'

/* Halaman contoh komponen bersama. Hanya terdaftar saat `npm run dev`. */
const ui = useUiStore()
const quota = ref(1)
const pending = ref(4)

const iso = (d, h = '10:00') => `${d}T${h}:00+07:00`
const base = {
  reserved_at: iso('2026-11-24', '09:12'),
  pickup_deadline: iso('2026-11-26', '22:00'),
  borrowed_at: null,
  due_date: null,
  completed_at: null,
  handed_over_by: null,
  is_late: false,
}
const loans = [
  { title: 'Dipesan, menunggu diambil', loan: { ...base, status: 'reserved' } },
  {
    title: 'Sedang dipinjam',
    loan: {
      ...base,
      status: 'borrowed',
      borrowed_at: '2026-11-25',
      due_date: '2026-12-02',
      handed_over_by: { name: 'Sinta Petugas' },
    },
  },
  {
    title: 'Terlambat',
    loan: {
      ...base,
      status: 'borrowed',
      borrowed_at: '2026-11-10',
      due_date: '2026-11-17',
      is_late: true,
      handed_over_by: { name: 'Sinta Petugas' },
    },
  },
  {
    title: 'Selesai',
    loan: {
      ...base,
      status: 'returned',
      borrowed_at: '2026-11-10',
      due_date: '2026-11-17',
      completed_at: '2026-11-15',
      handed_over_by: { name: 'Sinta Petugas' },
    },
  },
  { title: 'Dibatalkan', loan: { ...base, status: 'cancelled' } },
  { title: 'Tidak diambil', loan: { ...base, status: 'expired' } },
]

function order() {
  quota.value = Math.min(3, quota.value + 1)
  ui.pushToast('success', '“Laskar Pelangi” dipesan. Ambil sebelum Kamis, 26 Nov 2026 22.00.', {
    action: {
      label: 'Batalkan',
      run: async () => {
        await new Promise((r) => setTimeout(r, 600))
        quota.value = Math.max(0, quota.value - 1)
        ui.pushToast('success', 'Pesanan dibatalkan. Stok buku dikembalikan.')
      },
    },
  })
}
</script>

<template>
  <div class="container py-5" style="max-width: 1080px">
    <PageHeader
      title="Selamat sore, Sinta"
      :crumbs="[{ label: 'Panel', to: '/panel/dashboard' }, { label: 'Beranda' }]"
    >
      <template #lede>{{ pending }} pesanan menunggu diambil hari ini. Dua buku lewat batas kembali.</template>
      <template #actions>
        <button class="btn btn-outline-primary" @click="pending = Math.max(0, pending - 1)">
          Serahkan satu
        </button>
        <button class="btn btn-primary" @click="order">Coba pesan (notifikasi + Batalkan)</button>
      </template>
    </PageHeader>

    <section class="mb-5">
      <h2 class="h5 mb-3">Angka utama</h2>
      <div class="ow-figs">
        <KeyFigure :value="quota" :of="3" meter tone="tarum" label="Buku aktif kamu">
          Sisa {{ 3 - quota }} buku lagi yang bisa dipesan.
        </KeyFigure>
        <KeyFigure :value="pending" label="Menunggu diambil">Batas terdekat Kamis 22.00</KeyFigure>
        <KeyFigure :value="2" tone="bata" label="Lewat batas kembali">Paling lama 8 hari</KeyFigure>
        <KeyFigure :value="18000" :format="formatRupiah" tone="soga" label="Denda belum dibayar" />
      </div>
    </section>

    <section>
      <h2 class="h5 mb-3">Garis waktu pesanan</h2>
      <div class="ow-tls">
        <div v-for="x in loans" :key="x.title" class="ow-tlbox">
          <p class="small text-muted mb-3">{{ x.title }}</p>
          <LoanTimeline :loan="x.loan" />
        </div>
      </div>
      <h2 class="h6 mt-4 mb-2">Lebar sempit (ponsel)</h2>
      <div class="ow-tlbox" style="max-width: 340px">
        <LoanTimeline :loan="loans[1].loan" />
      </div>
    </section>
  </div>
</template>

<style scoped>
.ow-figs {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 2rem 2.5rem;
  padding: 1.5rem 0;
  border-block: 1px solid var(--ow-line);
}
.ow-tls {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
  gap: 1rem;
}
.ow-tlbox {
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  padding: 1rem 1.1rem 1.1rem;
}
@media (max-width: 575.98px) {
  .ow-tls {
    grid-template-columns: 1fr;
  }
}
</style>
