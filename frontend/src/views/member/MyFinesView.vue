<script setup>
import { computed, ref, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import * as fineService from '@/services/fineService'
import * as libraryInfo from '@/services/libraryInfoService'
import PageHeader from '@/components/PageHeader.vue'
import KeyFigure from '@/components/KeyFigure.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import { formatRupiah } from '@/utils/formatRupiah'
import { formatDate, formatTime } from '@/utils/formatDate'
import { errorText } from '@/utils/labels'

const fines = ref([])
const total = ref(0)
const hours = ref(null)
const loading = ref(true)
const error = ref('')
const typeLabel = { late: 'Terlambat mengembalikan', damaged: 'Buku rusak', lost: 'Buku hilang' }

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await fineService.myFines()
    fines.value = res.data
    total.value = res.total_unpaid ?? 0
  } catch (e) {
    error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)
onMounted(async () => {
  try {
    hours.value = await libraryInfo.get()
  } catch {
    hours.value = null
  }
})

const unpaid = computed(() => fines.value.filter((f) => f.payment_status === 'unpaid'))
const settled = computed(() => fines.value.filter((f) => f.payment_status !== 'unpaid'))
const detail = (f) => (f.type === 'late' ? `${typeLabel.late} ${f.late_days} hari` : typeLabel[f.type])
</script>

<template>
  <div>
    <PageHeader title="Denda" :crumbs="[{ label: 'Beranda', to: '/member' }, { label: 'Denda' }]">
      <template v-if="!loading && !error" #lede>
        <template v-if="total > 0">
          Lunasi tunai di meja petugas. Setelah lunas, kamu bisa memesan buku lagi.
        </template>
        <template v-else>Tidak ada denda yang perlu dibayar.</template>
      </template>
    </PageHeader>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <template v-else>
      <section class="ow-finetop">
        <KeyFigure
          :value="total"
          :format="formatRupiah"
          :tone="total > 0 ? 'bata' : 'daun'"
          label="Belum dibayar"
        >
          <template v-if="total > 0">Dari {{ unpaid.length }} catatan denda.</template>
          <template v-else>Semua denda sudah selesai.</template>
        </KeyFigure>
        <div class="ow-finetop__how">
          <h2 class="h6 mb-1">Cara membayar</h2>
          <p class="mb-0">
            Bayar tunai di meja petugas<template v-if="hours">
              pukul {{ formatTime(hours.opening_time) }}–{{ formatTime(hours.closing_time) }}</template
            >. Petugas mencatat pembayaranmu, lalu status di halaman ini berubah menjadi Lunas.
          </p>
        </div>
      </section>

      <section v-if="unpaid.length" class="mt-5">
        <h2 class="h4 mb-3">Belum dibayar</h2>
        <ul class="ow-finelist">
          <li v-for="f in unpaid" :key="f.id" class="ow-fine is-unpaid">
            <div class="ow-fine__main">
              <span class="ow-fine__book">{{ f.book?.title ?? 'Buku' }}</span>
              <span class="ow-fine__meta">{{ detail(f) }}, tercatat {{ formatDate(f.created_at) }}</span>
            </div>
            <span class="ow-fine__amount">{{ formatRupiah(f.amount) }}</span>
          </li>
        </ul>
      </section>

      <section v-if="settled.length" class="mt-5">
        <h2 class="h4 mb-3">Sudah selesai</h2>
        <ul class="ow-finelist">
          <li v-for="f in settled" :key="f.id" class="ow-fine">
            <div class="ow-fine__main">
              <span class="ow-fine__book">{{ f.book?.title ?? 'Buku' }}</span>
              <span class="ow-fine__meta">
                {{ detail(f) }}<template v-if="f.paid_at">, dibayar {{ formatDate(f.paid_at) }}</template>
              </span>
            </div>
            <span class="ow-fine__right">
              <span class="ow-fine__amount">{{ formatRupiah(f.amount) }}</span>
              <StatusBadge type="fine" :value="f.payment_status" />
            </span>
          </li>
        </ul>
      </section>

      <p class="ow-finenote">
        Denda keterlambatan baru tercatat di sini saat bukunya dikembalikan. Untuk buku yang masih
        kamu pinjam, perkiraan dendanya tampil di
        <RouterLink to="/member/loans">Pesanan saya</RouterLink>.
      </p>
    </template>
  </div>
</template>

<style scoped>
.ow-finetop {
  display: grid;
  grid-template-columns: minmax(200px, 1fr) minmax(0, 1.4fr);
  gap: 1.5rem 3rem;
  align-items: start;
  padding: 1.5rem 0;
  border-block: 1px solid var(--ow-line);
}
.ow-finetop__how {
  max-width: 52ch;
  color: var(--ow-ink-soft);
}
.ow-finetop__how h2 {
  font-family: var(--ow-font-ui);
  font-weight: 700;
  color: var(--ow-ink);
}
@media (max-width: 767.98px) {
  .ow-finetop {
    grid-template-columns: 1fr;
  }
}
.ow-finelist {
  list-style: none;
  margin: 0;
  padding: 0;
  border-top: 1px solid var(--ow-line);
}
.ow-fine {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 0.9rem 0;
  border-bottom: 1px solid var(--ow-line);
}
.ow-fine.is-unpaid {
  padding-left: 0.9rem;
  box-shadow: inset 3px 0 0 var(--ow-bata);
}
.ow-fine__main {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.ow-fine__book {
  font-family: var(--ow-font-display);
  font-weight: 600;
}
.ow-fine__meta {
  font-size: 0.875rem;
  color: var(--ow-ink-soft);
}
.ow-fine__right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.25rem;
}
.ow-fine__amount {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
.is-unpaid .ow-fine__amount {
  color: var(--ow-bata);
}
.ow-finenote {
  margin: 2rem 0 0;
  max-width: 62ch;
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
}
</style>
