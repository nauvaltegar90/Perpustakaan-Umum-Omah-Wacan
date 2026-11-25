<script setup>
import { ref, reactive, onMounted, onUnmounted } from 'vue'
import * as loanService from '@/services/loanService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useUiStore } from '@/stores/ui'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import FineSummary from '@/components/FineSummary.vue'
import { formatDate, formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { pickupCountdown } from '@/utils/pickupCountdown'
import { loanStatusKey, errorText } from '@/utils/labels'

const ui = useUiStore()
const filters = reactive({ group: 'active' })
const { items, meta, loading, error, page, load } = usePaginatedList(loanService.myLoans, filters)

const now = ref(Date.now())
let timer
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60000)))
onUnmounted(() => clearInterval(timer))

const cancelTarget = ref(null)
const busy = ref(false)
async function doCancel() {
  busy.value = true
  try {
    await loanService.cancel(cancelTarget.value.id)
    ui.pushToast('success', 'Pesanan dibatalkan.')
    cancelTarget.value = null
    await load()
  } catch (e) {
    if (!e.handled) ui.pushToast('error', errorText(e))
    cancelTarget.value = null
  } finally {
    busy.value = false
  }
}

const itemState = (it) => {
  if (!it.returned_at) return 'Belum dikembalikan'
  if (it.condition && it.condition !== 'good' && !it.settled_at) return 'Menunggu penyelesaian'
  return 'Sudah dikembalikan'
}
</script>

<template>
  <div>
    <h1 class="ow-page-title mb-3">Pesanan Saya</h1>
    <div class="ow-tabs mb-3">
      <button
        class="ow-chip"
        :class="{ active: filters.group === 'active' }"
        @click="filters.group = 'active'"
      >
        Aktif
      </button>
      <button
        class="ow-chip"
        :class="{ active: filters.group === 'history' }"
        @click="filters.group = 'history'"
      >
        Riwayat
      </button>
    </div>

    <LoadingSpinner v-if="loading && !items.length" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <EmptyState v-else-if="!items.length" message="Belum ada pesanan.">
      <router-link to="/member/catalog" class="btn btn-primary mt-3">Lihat katalog</router-link>
    </EmptyState>
    <div v-else class="d-flex flex-column gap-3">
      <div
        v-for="l in items"
        :key="l.id"
        class="ow-card"
        :style="{
          borderColor: l.status === 'borrowed' && l.is_late ? 'var(--ow-danger)' : undefined,
          opacity: ['returned', 'expired', 'cancelled'].includes(l.status) ? 0.75 : 1,
        }"
      >
        <div class="d-flex justify-content-between align-items-start mb-2">
          <strong>Pesanan #{{ l.id }}</strong>
          <StatusBadge type="loan" :value="loanStatusKey(l)" />
        </div>
        <ul class="list-unstyled mb-2">
          <li v-for="it in l.items" :key="it.id" class="py-1 border-bottom">
            <div class="d-flex justify-content-between gap-2">
              <span>{{ it.book.title }}</span>
              <span
                v-if="l.status !== 'reserved' && l.status !== 'cancelled' && l.status !== 'expired'"
                class="small text-muted text-end"
              >
                {{ itemState(it) }}
                <StatusBadge v-if="it.condition" type="condition" :value="it.condition" />
              </span>
            </div>
            <div
              v-if="it.returned_at && it.condition && it.condition !== 'good' && !it.settled_at"
              class="small"
              style="color: #b07a1a"
            >
              Menunggu penyelesaian · denda terlambat saat ini
              {{ formatRupiah(it.running_late_fine) }}
              (denda terlambat masih bertambah per hari)
            </div>
          </li>
        </ul>

        <div v-if="l.status === 'reserved'" class="small">
          <div class="text-muted">Dipesan {{ formatDateTime(l.reserved_at) }}</div>
          <div>
            <strong>{{ pickupCountdown(l.pickup_deadline, now).text }}</strong>
            · batas ambil {{ formatDateTime(l.pickup_deadline) }}
          </div>
          <button class="btn btn-outline-danger btn-sm mt-2" @click="cancelTarget = l">
            Batalkan pesanan
          </button>
        </div>
        <div v-else-if="l.status === 'borrowed'" class="small">
          Dipinjam {{ formatDate(l.borrowed_at) }} · jatuh tempo {{ formatDate(l.due_date) }}
        </div>
        <div v-else-if="l.status === 'returned'" class="small text-muted">
          Selesai {{ formatDate(l.completed_at) }}
        </div>
        <div v-else-if="l.status === 'expired'" class="small text-muted">Batas ambil terlewat.</div>

        <div v-if="l.items.some((i) => i.fines?.length)" class="mt-2 small">
          <div class="fw-semibold">Denda</div>
          <FineSummary :fines="l.items.flatMap((i) => i.fines || [])" />
        </div>
      </div>
    </div>

    <PaginationBar :meta="meta" @change="page = $event" />

    <ConfirmModal
      :show="!!cancelTarget"
      title="Batalkan pesanan"
      confirm-text="Batalkan pesanan"
      danger
      :busy="busy"
      message="Pesanan ini akan dibatalkan dan stok dikembalikan. Lanjutkan?"
      @confirm="doCancel"
      @cancel="cancelTarget = null"
    />
  </div>
</template>
