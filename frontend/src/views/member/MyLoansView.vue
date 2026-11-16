<script setup>
import { ref, watch, onMounted } from 'vue'
import loanService from '@/services/loanService'
import { useUiStore } from '@/stores/ui'
import { formatDate, formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { pickupCountdown } from '@/utils/pickupCountdown'
import StatusBadge from '@/components/StatusBadge.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const ui = useUiStore()

const activeGroup = ref('active')
const loans = ref([])
const loading = ref(true)
const error = ref('')

// State modal pembatalan pesanan
const loanToCancel = ref(null)
const cancelling = ref(false)

async function loadLoans() {
  loading.value = true
  error.value = ''
  try {
    const res = await loanService.myLoans({ group: activeGroup.value })
    loans.value = res.data?.data || []
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

watch(activeGroup, loadLoans)

async function confirmCancel() {
  if (!loanToCancel.value) return
  cancelling.value = true
  try {
    await loanService.cancel(loanToCancel.value.id)
    ui.pushToast('success', 'Pesanan dibatalkan.')
    loanToCancel.value = null
    await loadLoans()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal membatalkan pesanan.')
  } finally {
    cancelling.value = false
  }
}

onMounted(loadLoans)
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Pesanan & Pinjaman Saya</h1>
        <p class="text-ow-muted mb-0">
          Pantau batas waktu pengambilan, jatuh tempo, dan riwayat peminjaman.
        </p>
      </div>
    </div>

    <!-- Tab Aktif & Riwayat -->
    <ul class="nav nav-tabs mb-4">
      <li class="nav-item">
        <button
          type="button"
          class="nav-link fw-medium"
          :class="{ active: activeGroup === 'active' }"
          @click="activeGroup = 'active'"
        >
          Aktif
        </button>
      </li>
      <li class="nav-item">
        <button
          type="button"
          class="nav-link fw-medium"
          :class="{ active: activeGroup === 'history' }"
          @click="activeGroup = 'history'"
        >
          Riwayat
        </button>
      </li>
    </ul>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadLoans" />
    <EmptyState v-else-if="loans.length === 0" message="Belum ada pesanan.">
      <router-link to="/member/catalog" class="btn btn-ow-primary btn-sm mt-2"
        >Lihat Katalog Buku</router-link
      >
    </EmptyState>

    <!-- Daftar kartu transaksi -->
    <div v-else class="d-flex flex-column gap-3">
      <div
        v-for="loan in loans"
        :key="loan.id"
        class="ow-card p-3 p-md-4"
        :class="{ 'opacity-75': activeGroup === 'history' }"
        :style="loan.is_late ? { borderColor: 'var(--ow-danger)', borderWidth: '2px' } : {}"
      >
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <StatusBadge type="loan" :value="loan.status" :late="loan.is_late" />
              <span class="text-ow-muted small"
                >Dipesan: {{ formatDateTime(loan.reserved_at) }}</span
              >
            </div>

            <div v-if="loan.status === 'reserved'" class="small fw-medium text-primary mt-1">
              <i class="bi bi-clock me-1"></i>
              {{ pickupCountdown(loan.pickup_deadline) }} (Batas:
              {{ formatDateTime(loan.pickup_deadline) }})
            </div>
            <div
              v-else-if="loan.status === 'borrowed'"
              class="small mt-1"
              :class="loan.is_late ? 'text-danger fw-bold' : 'text-ow-muted'"
            >
              <i class="bi bi-calendar-event me-1"></i>
              Jatuh tempo: {{ formatDate(loan.due_date) }}
            </div>
            <div v-else-if="loan.completed_at" class="small text-ow-muted mt-1">
              Selesai pada: {{ formatDate(loan.completed_at) }}
            </div>
          </div>

          <button
            v-if="loan.status === 'reserved'"
            type="button"
            class="btn btn-sm btn-outline-danger"
            @click="loanToCancel = loan"
          >
            Batalkan pesanan
          </button>
        </div>

        <!-- Daftar buku dalam transaksi -->
        <div class="border-top border-ow pt-3">
          <div
            v-for="item in loan.items"
            :key="item.id"
            class="d-flex justify-content-between align-items-center flex-wrap gap-2 py-2 border-bottom border-ow last-border-0"
          >
            <div>
              <div class="fw-medium">{{ item.book?.title }}</div>
              <div class="small text-ow-muted">{{ item.book?.author }}</div>
            </div>

            <div class="text-end small">
              <span v-if="!item.returned_at" class="text-ow-muted">
                {{ loan.status === 'reserved' ? 'Menunggu diambil' : 'Sedang dipinjam' }}
              </span>
              <div v-else>
                <span class="text-ow-muted me-2">Kembali {{ formatDate(item.returned_at) }}</span>
                <StatusBadge v-if="item.condition" type="condition" :value="item.condition" />
              </div>

              <!-- Keterangan Fase 2 bila rusak/hilang belum selesai -->
              <div v-if="item.returned_at && !item.settled_at" class="text-danger mt-1">
                Menunggu penyelesaian
                <span v-if="item.running_late_fine > 0">
                  (Perkiraan denda berjalan: {{ formatRupiah(item.running_late_fine) }}, bertambah
                  per hari)
                </span>
              </div>
            </div>
          </div>
        </div>

        <div
          v-if="loan.total_unpaid_fine > 0"
          class="mt-3 pt-2 d-flex justify-content-between align-items-center text-danger small fw-bold"
        >
          <span>Total denda belum dibayar pada transaksi ini:</span>
          <span>{{ formatRupiah(loan.total_unpaid_fine) }}</span>
        </div>
      </div>
    </div>

    <!-- Modal konfirmasi batalkan pesanan -->
    <ConfirmModal
      :show="Boolean(loanToCancel)"
      title="Batalkan Pesanan"
      message="Apakah kamu yakin ingin membatalkan pesanan buku ini? Stok buku akan dikembalikan ke katalog."
      confirm-text="Ya, Batalkan"
      danger
      :loading="cancelling"
      @confirm="confirmCancel"
      @cancel="loanToCancel = null"
    />
  </div>
</template>
