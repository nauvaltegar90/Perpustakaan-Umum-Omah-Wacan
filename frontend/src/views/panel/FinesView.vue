<script setup>
import { ref, reactive, watch } from 'vue'
import * as fineService from '@/services/fineService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useDebounce } from '@/composables/useDebounce'
import DataTable from '@/components/DataTable.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import SearchFilterBar from '@/components/SearchFilterBar.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDate } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'

const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '', payment_status: '', type: '' })
watch(debounced, (v) => (filters.search = v))
const { items, meta, loading, error, page, load } = usePaginatedList(fineService.list, filters, 10)

const columns = [
  { key: 'member', label: 'Anggota' },
  { key: 'book', label: 'Buku' },
  { key: 'type', label: 'Jenis' },
  { key: 'late_days', label: 'Hari terlambat' },
  { key: 'amount', label: 'Nominal' },
  { key: 'payment_status', label: 'Status' },
  { key: 'received_by', label: 'Penerima' },
  { key: 'created_at', label: 'Tanggal' },
]
const typeLabel = { late: 'Terlambat', damaged: 'Rusak', lost: 'Hilang' }
</script>

<template>
  <div>
    <h1 class="ow-page-title mb-3">Denda</h1>
    <SearchFilterBar v-model="search" placeholder="Cari nama atau nomor anggota">
      <select v-model="filters.payment_status" class="form-select w-auto" aria-label="Status bayar">
        <option value="">Semua status</option>
        <option value="unpaid">Belum dibayar</option>
        <option value="paid">Lunas</option>
        <option value="waived">Dihapus (buku diganti)</option>
      </select>
      <select v-model="filters.type" class="form-select w-auto" aria-label="Jenis denda">
        <option value="">Semua jenis</option>
        <option value="late">Terlambat</option>
        <option value="damaged">Rusak</option>
        <option value="lost">Hilang</option>
      </select>
    </SearchFilterBar>
    <p class="small text-muted">Pembayaran dicatat per transaksi, bukan per baris denda.</p>
    <DataTable
      :columns="columns"
      :rows="items"
      :loading="loading"
      :error="error"
      has-actions
      empty-text="Tidak ada denda."
      @retry="load"
    >
      <template #cell-member="{ row }"
        >{{ row.member?.name }}
        <span class="text-muted small">{{ row.member?.member_number }}</span></template
      >
      <template #cell-book="{ row }">{{ row.book?.title }}</template>
      <template #cell-type="{ row }">{{ typeLabel[row.type] }}</template>
      <template #cell-late_days="{ row }">{{ row.type === 'late' ? row.late_days : '-' }}</template>
      <template #cell-amount="{ row }">{{ formatRupiah(row.amount) }}</template>
      <template #cell-payment_status="{ row }"
        ><StatusBadge type="fine" :value="row.payment_status"
      /></template>
      <template #cell-received_by="{ row }">{{ row.received_by?.name || '-' }}</template>
      <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>
      <template #actions="{ row }">
        <router-link
          :to="{ name: 'panel-loans', query: { open: row.loan_id } }"
          class="btn btn-sm btn-outline-primary"
          >Buka transaksi</router-link
        >
      </template>
    </DataTable>
    <PaginationBar :meta="meta" @change="page = $event" />
  </div>
</template>
