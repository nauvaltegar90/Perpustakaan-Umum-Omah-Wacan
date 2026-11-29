<script setup>
import { computed, reactive, ref, watch, onMounted, onUnmounted } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import * as loanService from '@/services/loanService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useCancelLoan } from '@/composables/useCancelLoan'
import PageHeader from '@/components/PageHeader.vue'
import LoanCard from '@/components/LoanCard.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'

const route = useRoute()

// Satu komponen untuk dua halaman: /member/loans (pesanan berjalan) dan
// /member/history (riwayat). Kelompoknya diambil dari meta route.
const groupFromRoute = () => (route.meta.group === 'history' ? 'history' : 'active')
const filters = reactive({ group: groupFromRoute() })
const { items, meta, loading, error, page, load } = usePaginatedList(loanService.myLoans, filters)

watch(
  () => route.meta.group,
  () => (filters.group = groupFromRoute()),
)
const isHistory = computed(() => filters.group === 'history')
const title = computed(() => (isHistory.value ? 'Riwayat' : 'Pesanan saya'))

const now = ref(Date.now())
let timer
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60000)))
onUnmounted(() => clearInterval(timer))

const cancel = useCancelLoan(load)

const lede = computed(() => {
  if (filters.group === 'history')
    return 'Pesanan yang sudah selesai, dibatalkan, atau tidak diambil.'
  return 'Buku yang sedang kamu pesan atau pinjam, beserta batas waktunya.'
})
</script>

<template>
  <div>
    <PageHeader :title="title" :crumbs="[{ label: 'Beranda', to: '/member' }, { label: title }]">
      <template #lede>{{ lede }}</template>
      <!-- Di ponsel menu bawah tidak memuat Riwayat, jadi tautannya ada di sini. -->
      <template #actions>
        <RouterLink v-if="!isHistory" to="/member/history" class="btn btn-outline-primary">
          <i class="bi bi-clock-history" aria-hidden="true"></i>Lihat riwayat
        </RouterLink>
        <RouterLink v-else to="/member/loans" class="btn btn-outline-primary">
          <i class="bi bi-journal-check" aria-hidden="true"></i>Pesanan yang berjalan
        </RouterLink>
      </template>
    </PageHeader>

    <LoadingSpinner v-if="loading && !items.length" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <div v-else-if="!items.length" class="ow-empty">
      <template v-if="filters.group === 'active'">
        <h2 class="h4">Belum ada pesanan aktif</h2>
        <p>Pesan buku dari katalog, lalu ambil di meja petugas sebelum batas ambil.</p>
        <RouterLink to="/member/catalog" class="btn btn-primary">Buka katalog</RouterLink>
      </template>
      <template v-else>
        <h2 class="h4">Riwayat masih kosong</h2>
        <p>Pesanan yang sudah selesai, dibatalkan, atau tidak diambil akan tercatat di sini.</p>
      </template>
    </div>
    <div v-else class="ow-loanlist" :class="{ 'is-loading': loading }">
      <LoanCard v-for="l in items" :key="l.id" :loan="l" :now="now" @cancel="cancel.ask" />
    </div>

    <PaginationBar :meta="meta" @change="page = $event" />

    <ConfirmModal
      :show="!!cancel.target.value"
      title="Batalkan pesanan"
      confirm-text="Batalkan pesanan"
      danger
      :busy="cancel.busy.value"
      @confirm="cancel.confirm"
      @cancel="cancel.cancel"
    >
      Pesanan nomor {{ cancel.target.value?.id }} akan dibatalkan dan bukunya kembali tersedia untuk
      anggota lain. Pembatalan tidak bisa diurungkan.
    </ConfirmModal>
  </div>
</template>

<style scoped>
.ow-loanlist {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 440px), 1fr));
  gap: 1rem;
  align-items: start;
  transition: opacity 0.15s ease;
}
.ow-loanlist.is-loading {
  opacity: 0.6;
}
.ow-empty {
  max-width: 56ch;
  padding: 1rem 0 2rem;
}
.ow-empty p {
  color: var(--ow-ink-soft);
}
</style>
