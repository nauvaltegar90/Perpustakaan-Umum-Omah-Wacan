<script setup>
import { ref, watch, onMounted } from 'vue'
import fineService from '@/services/fineService'
import { useDebounce } from '@/composables/useDebounce'
import { formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { FINE_TYPE_LABELS } from '@/utils/labels'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const fines = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(true)
const error = ref('')

const searchInput = ref('')
const debouncedSearch = useDebounce(searchInput, 400)
const statusFilter = ref('')
const typeFilter = ref('')
const currentPage = ref(1)

async function loadFines() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: currentPage.value }
    if (debouncedSearch.value.trim()) params.search = debouncedSearch.value.trim()
    if (statusFilter.value) params.payment_status = statusFilter.value
    if (typeFilter.value) params.type = typeFilter.value

    const res = await fineService.list(params)
    fines.value = res.data?.data || []
    if (res.data?.meta) meta.value = res.data.meta
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

watch([debouncedSearch, statusFilter, typeFilter], () => {
  currentPage.value = 1
  loadFines()
})

onMounted(loadFines)
</script>

<template>
  <div>
    <div class="mb-4">
      <h1 class="h3 mb-1" style="color: var(--ow-primary)">Daftar Denda</h1>
      <p class="text-ow-muted mb-0">Pembayaran dicatat per transaksi, bukan per baris denda.</p>
    </div>

    <div class="ow-card p-3 mb-4">
      <div class="row g-2">
        <div class="col-12 col-md-5">
          <input
            v-model="searchInput"
            type="search"
            class="form-control form-control-sm"
            placeholder="Cari nama atau nomor anggota..."
          />
        </div>
        <div class="col-6 col-md-4">
          <select v-model="statusFilter" class="form-select form-select-sm">
            <option value="">Semua Status Bayar</option>
            <option value="unpaid">Belum dibayar</option>
            <option value="paid">Lunas</option>
            <option value="waived">Dihapus</option>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <select v-model="typeFilter" class="form-select form-select-sm">
            <option value="">Semua Jenis Denda</option>
            <option value="late">Terlambat</option>
            <option value="damaged">Rusak</option>
            <option value="lost">Hilang</option>
          </select>
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadFines" />
    <EmptyState v-else-if="fines.length === 0" message="Belum ada data denda." />

    <div v-else class="ow-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Anggota</th>
              <th>Buku</th>
              <th>Jenis</th>
              <th>Nominal</th>
              <th>Status</th>
              <th>Petugas Penerima</th>
              <th>Tanggal</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="f in fines" :key="f.id">
              <td>
                <div class="fw-medium">{{ f.member?.name }}</div>
                <div class="text-ow-muted">{{ f.member?.member_number }}</div>
              </td>
              <td>{{ f.book?.title }}</td>
              <td>
                {{ FINE_TYPE_LABELS[f.type] || f.type }}
                <span v-if="f.type === 'late' && f.late_days" class="text-ow-muted"
                  >({{ f.late_days }} hr)</span
                >
              </td>
              <td class="fw-bold">{{ formatRupiah(f.amount) }}</td>
              <td><StatusBadge type="fine" :value="f.payment_status" /></td>
              <td>{{ f.received_by?.name || '-' }}</td>
              <td>{{ formatDateTime(f.paid_at || f.created_at) }}</td>
              <td class="text-end text-nowrap">
                <router-link
                  :to="{
                    path: '/panel/loans',
                    query: { status: '', search: f.member?.member_number || f.member?.name },
                  }"
                  class="btn btn-sm btn-outline-secondary"
                >
                  Buka transaksi
                </router-link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="p-3 border-top border-ow">
        <PaginationBar
          :meta="meta"
          @change="
            (p) => {
              currentPage = p
              loadFines()
            }
          "
        />
      </div>
    </div>
  </div>
</template>
