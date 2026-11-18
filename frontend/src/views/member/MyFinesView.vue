<script setup>
import { ref, onMounted } from 'vue'
import fineService from '@/services/fineService'
import { formatRupiah } from '@/utils/formatRupiah'
import { FINE_TYPE_LABELS } from '@/utils/labels'
import StatusBadge from '@/components/StatusBadge.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const fines = ref([])
const totalUnpaid = ref(0)
const loading = ref(true)
const error = ref('')

async function loadFines() {
  loading.value = true
  error.value = ''
  try {
    const res = await fineService.myFines()
    fines.value = res.data?.data || []
    totalUnpaid.value = res.data?.total_unpaid || 0
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

onMounted(loadFines)
</script>

<template>
  <div>
    <!-- Spanduk kuning bila ada denda belum dibayar -->
    <div v-if="totalUnpaid > 0" class="alert alert-warning mb-4" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      Lunasi denda di meja petugas untuk bisa memesan lagi.
    </div>

    <div class="ow-card p-4 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Denda Saya</h1>
        <p class="text-ow-muted small mb-0">
          Pembayaran denda hanya dilayani secara tunai di meja petugas.
        </p>
      </div>
      <div
        class="p-3 rounded text-end"
        style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
      >
        <div class="small text-ow-muted">Total denda belum dibayar</div>
        <div
          class="h4 mb-0 fw-bold"
          :style="{ color: totalUnpaid > 0 ? 'var(--ow-danger)' : 'var(--ow-primary)' }"
        >
          {{ formatRupiah(totalUnpaid) }}
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadFines" />
    <EmptyState v-else-if="fines.length === 0" message="Tidak ada denda." />

    <div v-else class="d-flex flex-column gap-3">
      <div v-for="fine in fines" :key="fine.id" class="ow-card p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
          <div>
            <h2 class="h6 mb-1">{{ fine.book?.title }}</h2>
            <div class="small text-ow-muted">
              Jenis: <strong>{{ FINE_TYPE_LABELS[fine.type] || fine.type }}</strong>
              <span v-if="fine.type === 'late' && fine.late_days">
                ({{ fine.late_days }} hari terlambat)</span
              >
            </div>
          </div>
          <div class="text-end">
            <div class="fw-bold mb-1">{{ formatRupiah(fine.amount) }}</div>
            <StatusBadge type="fine" :value="fine.payment_status" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
