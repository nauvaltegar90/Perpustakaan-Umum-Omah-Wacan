<script setup>
import { ref, onMounted } from 'vue'
import * as fineService from '@/services/fineService'
import StatusBadge from '@/components/StatusBadge.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'
import { formatRupiah } from '@/utils/formatRupiah'
import { errorText } from '@/utils/labels'

const fines = ref([])
const total = ref(0)
const loading = ref(true)
const error = ref('')
const typeLabel = { late: 'Terlambat', damaged: 'Rusak', lost: 'Hilang' }

async function load() {
  loading.value = true
  error.value = ''
  try {
    const res = await fineService.myFines()
    fines.value = res.data
    total.value = res.total_unpaid
  } catch (e) {
    error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>

<template>
  <div>
    <h1 class="ow-page-title mb-3">Denda Saya</h1>
    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <template v-else>
      <div class="ow-card mb-3">
        <div class="text-muted small">Total denda belum dibayar</div>
        <div
          class="fs-3 fw-bold"
          :style="{ color: total > 0 ? 'var(--ow-danger)' : 'var(--ow-primary)' }"
        >
          {{ formatRupiah(total) }}
        </div>
        <div class="small text-muted mt-1">
          Pembayaran denda hanya dilayani secara tunai di meja petugas.
        </div>
      </div>
      <EmptyState v-if="!fines.length" message="Tidak ada denda." />
      <div v-else class="d-flex flex-column gap-2">
        <div
          v-for="f in fines"
          :key="f.id"
          class="ow-card d-flex justify-content-between align-items-center gap-2"
        >
          <div>
            <div class="fw-semibold">{{ f.book?.title }}</div>
            <div class="small text-muted">
              {{ typeLabel[f.type] }}<span v-if="f.type === 'late'"> · {{ f.late_days }} hari</span>
            </div>
          </div>
          <div class="text-end">
            <div class="fw-semibold">{{ formatRupiah(f.amount) }}</div>
            <StatusBadge type="fine" :value="f.payment_status" />
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
