<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { RouterLink } from 'vue-router'
import * as dashboardService from '@/services/dashboardService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import KeyFigure from '@/components/KeyFigure.vue'
import StaffLoanRow from '@/components/StaffLoanRow.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import { formatRupiah } from '@/utils/formatRupiah'
import { formatDateTimeShort } from '@/utils/formatDate'
import { errorText } from '@/utils/labels'

const auth = useAuthStore()
const ui = useUiStore()
const stats = ref(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    stats.value = await dashboardService.stats()
    ui.counts = { pending_pickup: stats.value.pending_pickup, late: stats.value.late }
  } catch (e) {
    error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const now = ref(Date.now())
let timer
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60000)))
onUnmounted(() => clearInterval(timer))

const greeting = computed(() => {
  const h = Number(
    new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', hour: 'numeric', hourCycle: 'h23' }).format(
      now.value,
    ),
  )
  const part = h < 11 ? 'pagi' : h < 15 ? 'siang' : h < 18 ? 'sore' : 'malam'
  const first = (auth.user?.name ?? '').split(/\s+/)[0]
  return `Selamat ${part}${first ? `, ${first}` : ''}`
})

const lede = computed(() => {
  const s = stats.value
  if (!s) return ''
  const parts = []
  if (s.pending_pickup) parts.push(`${s.pending_pickup} pesanan menunggu diambil`)
  if (s.late) parts.push(`${s.late} pinjaman lewat batas kembali`)
  if (!parts.length) return 'Tidak ada pesanan yang menunggu dan tidak ada pinjaman terlambat.'
  return `${parts.join(', ')}.`
})

const nearest = computed(() => stats.value?.expiring_soon?.[0])
const detailLink = (l) => ({ name: 'panel-loans', query: { status: l.status === 'reserved' ? 'reserved' : 'late', open: l.id } })
</script>

<template>
  <div>
    <PageHeader :title="greeting" card>
      <template v-if="stats" #lede>{{ lede }}</template>
      <template #actions>
        <RouterLink :to="{ name: 'panel-loans', query: { status: 'reserved' } }" class="btn btn-primary">
          <i class="bi bi-arrow-left-right" aria-hidden="true"></i>Layani peminjaman
        </RouterLink>
      </template>
    </PageHeader>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <template v-else-if="stats">
      <section class="ow-figs" aria-label="Ringkasan hari ini">
        <RouterLink :to="{ name: 'panel-loans', query: { status: 'reserved' } }" class="ow-figlink">
          <KeyFigure :value="stats.pending_pickup" tone="tarum" label="Menunggu diambil">
            <template v-if="nearest">Batas terdekat {{ formatDateTimeShort(nearest.pickup_deadline) }}</template>
            <template v-else>Tidak ada pesanan baru</template>
          </KeyFigure>
        </RouterLink>
        <RouterLink :to="{ name: 'panel-loans', query: { status: 'borrowed' } }" class="ow-figlink">
          <KeyFigure :value="stats.borrowed" label="Sedang dipinjam">Termasuk yang terlambat</KeyFigure>
        </RouterLink>
        <RouterLink :to="{ name: 'panel-loans', query: { status: 'late' } }" class="ow-figlink">
          <KeyFigure :value="stats.late" :tone="stats.late ? 'bata' : 'ink'" label="Lewat batas kembali">
            {{ stats.late ? 'Denda bertambah tiap hari' : 'Semua tepat waktu' }}
          </KeyFigure>
        </RouterLink>
        <RouterLink :to="{ name: 'panel-fines' }" class="ow-figlink">
          <KeyFigure
            :value="stats.unpaid_fines_total"
            :format="formatRupiah"
            :tone="stats.unpaid_fines_total ? 'soga' : 'ink'"
            size="md"
            label="Denda belum dibayar"
          >
            Semua anggota
          </KeyFigure>
        </RouterLink>
      </section>

      <section class="mt-5">
        <div class="ow-sectionhead">
          <h2 class="h4 mb-0">Batas ambilnya paling dekat</h2>
          <RouterLink :to="{ name: 'panel-loans', query: { status: 'reserved' } }">Semua pesanan</RouterLink>
        </div>
        <p v-if="!stats.expiring_soon.length" class="ow-quiet">
          Tidak ada pesanan yang menunggu diambil.
        </p>
        <div v-else class="ow-rows">
          <StaffLoanRow v-for="l in stats.expiring_soon" :key="l.id" :loan="l" :now="now">
            <template #actions>
              <RouterLink :to="detailLink(l)" class="btn btn-sm btn-outline-primary">Layani</RouterLink>
            </template>
          </StaffLoanRow>
        </div>
      </section>

      <section class="mt-5">
        <div class="ow-sectionhead">
          <h2 class="h4 mb-0">Lewat batas kembali</h2>
          <RouterLink :to="{ name: 'panel-loans', query: { status: 'late' } }">Semua yang terlambat</RouterLink>
        </div>
        <p v-if="!stats.late_loans.length" class="ow-quiet">Tidak ada pinjaman yang terlambat.</p>
        <div v-else class="ow-rows">
          <StaffLoanRow v-for="l in stats.late_loans" :key="l.id" :loan="l" :now="now">
            <template #actions>
              <RouterLink :to="detailLink(l)" class="btn btn-sm btn-outline-primary">Rincian</RouterLink>
            </template>
          </StaffLoanRow>
        </div>
      </section>
    </template>
  </div>
</template>

<style scoped>
/* Empat ringkasan: masing-masing kartu sendiri. */
.ow-figs {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1rem;
}
.ow-figlink {
  display: block;
  padding: 1.25rem 1.25rem 1.35rem;
  color: inherit;
  text-decoration: none;
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  transition: border-color 0.15s ease;
}
.ow-figlink:hover {
  border-color: var(--ow-tarum);
}
.ow-figlink:hover :deep(.ow-figure__label) {
  text-decoration: underline;
}
@media (max-width: 1199.98px) {
  .ow-figs {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 419.98px) {
  .ow-figs {
    grid-template-columns: minmax(0, 1fr);
  }
}
.ow-sectionhead {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: baseline;
  gap: 0.25rem 1rem;
  margin-bottom: 0.9rem;
}
.ow-rows {
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  overflow: hidden;
}
.ow-rows > :last-child {
  border-bottom: 0;
}
.ow-quiet {
  padding: 1rem 0;
  color: var(--ow-ink-soft);
}
</style>
