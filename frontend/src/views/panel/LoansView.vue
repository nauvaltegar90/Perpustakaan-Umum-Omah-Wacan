<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import * as loanService from '@/services/loanService'
import * as settingService from '@/services/settingService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useDebounce } from '@/composables/useDebounce'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import DataTable from '@/components/DataTable.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import SearchFilterBar from '@/components/SearchFilterBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import ReturnItemsForm from '@/components/ReturnItemsForm.vue'
import FineSummary from '@/components/FineSummary.vue'
import { formatDate, formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { loanStatusKey, errorText, formatMemberNumber } from '@/utils/labels'

const route = useRoute()
const auth = useAuthStore()
const ui = useUiStore()

const tabs = [
  { value: 'reserved', label: 'Dipesan' },
  { value: 'borrowed', label: 'Dipinjam' },
  { value: 'late', label: 'Terlambat' },
  { value: 'returned', label: 'Selesai' },
  { value: '', label: 'Semua' },
]
const validTabs = tabs.map((t) => t.value)
const initial = validTabs.includes(route.query.status) ? route.query.status : 'reserved'

const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '', status: initial })
watch(debounced, (v) => (filters.search = v))
const { items, meta, loading, error, page, load } = usePaginatedList(loanService.list, filters, 10)

const columns = [
  { key: 'member', label: 'Anggota' },
  { key: 'books', label: 'Buku' },
  { key: 'reserved_at', label: 'Dipesan' },
  { key: 'deadline', label: 'Batas / jatuh tempo' },
  { key: 'status', label: 'Status' },
]

const settings = ref(null)
onMounted(async () => {
  try {
    settings.value = await settingService.get()
  } catch {
    settings.value = null
  }
  if (route.query.open) openDetail({ id: Number(route.query.open) })
})

const busy = ref(false)
const modalError = ref('')
const modal = reactive({ type: null, loan: null }) // handover | return | pay | cancel | detail
function open(type, loan) {
  modal.type = type
  modal.loan = loan
  modalError.value = ''
  returnItems.value = []
}
function close() {
  modal.type = null
  modal.loan = null
}

async function openDetail(row) {
  try {
    const loan = await loanService.get(row.id)
    open('detail', loan)
  } catch (e) {
    if (!e.handled) ui.pushToast('error', errorText(e))
  }
}

async function run(fn, okMessage) {
  busy.value = true
  modalError.value = ''
  try {
    const res = await fn()
    ui.pushToast('success', okMessage)
    await load()
    return res
  } catch (e) {
    if (!e.handled) modalError.value = errorText(e)
    return null
  } finally {
    busy.value = false
  }
}

async function doHandover() {
  if (await run(() => loanService.handover(modal.loan.id), 'Buku berhasil diserahkan.')) close()
}
async function doCancel() {
  if (await run(() => loanService.cancel(modal.loan.id), 'Pesanan dibatalkan.')) close()
}
const returnItems = ref([])
async function doReturn() {
  if (!returnItems.value.length) {
    modalError.value = 'Pilih minimal satu buku yang dikembalikan.'
    return
  }
  if (
    await run(
      () => loanService.returnItems(modal.loan.id, returnItems.value),
      'Pengembalian dicatat.',
    )
  )
    close()
}
async function doPay() {
  const res = await run(() => loanService.pay(modal.loan.id), 'Pembayaran diterima.')
  if (res) close()
}
async function doReplace(item) {
  const r = await run(() => loanService.replaceItem(item.id), 'Buku pengganti diterima.')
  if (r) modal.loan = await loanService.get(modal.loan.id)
}

// koreksi kondisi (admin)
const correcting = ref(null)
const newCondition = ref('good')
function startCorrect(it) {
  correcting.value = it
  newCondition.value = it.condition
}
async function doCorrect() {
  const r = await run(
    () => loanService.correctCondition(correcting.value.id, newCondition.value),
    'Kondisi buku dikoreksi.',
  )
  if (r) {
    correcting.value = null
    modal.loan = await loanService.get(modal.loan.id)
  }
}

// pratinjau denda (angka final tetap dari server)
function todayJakarta() {
  return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(new Date())
}
function lateDaysFor(due) {
  if (!due) return 0
  const [y1, m1, d1] = todayJakarta().split('-').map(Number)
  const [y2, m2, d2] = due.split('-').map(Number)
  return Math.max(0, Math.round((Date.UTC(y1, m1 - 1, d1) - Date.UTC(y2, m2 - 1, d2)) / 86400000))
}
const preview = computed(() => {
  if (modal.type !== 'return' || !settings.value) return null
  const days = lateDaysFor(modal.loan.due_date)
  let total = 0
  for (const sel of returnItems.value) {
    if (sel.condition === 'good') total += days * settings.value.late_fine_per_day
    else if (sel.condition === 'damaged') total += settings.value.damaged_fine
    else total += settings.value.lost_fine
  }
  return { days, total }
})

const payLines = computed(() => {
  if (modal.type !== 'pay') return { fines: [], running: [], total: 0 }
  const fines = modal.loan.items.flatMap((i) =>
    (i.fines || []).filter((f) => f.payment_status === 'unpaid'),
  )
  const running = modal.loan.items.filter(
    (i) =>
      i.returned_at &&
      !i.settled_at &&
      i.condition &&
      i.condition !== 'good' &&
      i.running_late_fine > 0,
  )
  const total =
    fines.reduce((s, f) => s + f.amount, 0) + running.reduce((s, i) => s + i.running_late_fine, 0)
  return { fines, running, total }
})

const conditionLabel = { good: 'Baik', damaged: 'Rusak', lost: 'Hilang' }
const canReturn = (l) => l.status === 'borrowed' && l.items.some((i) => !i.returned_at)
const canPay = (l) => l.total_unpaid_fine > 0
const needsSettle = (it) =>
  it.returned_at && !it.settled_at && it.condition && it.condition !== 'good'
const canCorrect = (it) =>
  it.returned_at && it.condition && !it.fines?.some((f) => f.payment_status === 'paid')
</script>

<template>
  <div>
    <h1 class="ow-page-title mb-3">Peminjaman</h1>
    <div class="ow-tabs mb-3">
      <button
        v-for="t in tabs"
        :key="t.label"
        class="ow-chip"
        :class="{ active: filters.status === t.value }"
        @click="filters.status = t.value"
      >
        {{ t.label }}
      </button>
    </div>
    <SearchFilterBar v-model="search" placeholder="Cari nama, nomor anggota, atau judul" />

    <DataTable
      :columns="columns"
      :rows="items"
      :loading="loading"
      :error="error"
      has-actions
      empty-text="Tidak ada transaksi."
      @retry="load"
    >
      <template #cell-member="{ row }"
        >{{ row.member?.name }}
        <div class="small text-muted">
          {{ formatMemberNumber(row.member?.member_number) }}
        </div></template
      >
      <template #cell-books="{ row }">{{ row.items.map((i) => i.book.title).join(', ') }}</template>
      <template #cell-reserved_at="{ row }">{{ formatDateTime(row.reserved_at) }}</template>
      <template #cell-deadline="{ row }">
        <template v-if="row.status === 'reserved'">{{
          formatDateTime(row.pickup_deadline)
        }}</template>
        <template v-else-if="row.due_date">{{ formatDate(row.due_date) }}</template>
        <template v-else>-</template>
      </template>
      <template #cell-status="{ row }"
        ><StatusBadge type="loan" :value="loanStatusKey(row)"
      /></template>
      <template #actions="{ row }">
        <button class="btn btn-sm btn-outline-secondary" @click="openDetail(row)">Rincian</button>
        <template v-if="row.status === 'reserved'">
          <button class="btn btn-sm btn-primary" @click="open('handover', row)">Serahkan</button>
          <button class="btn btn-sm btn-outline-danger" @click="open('cancel', row)">
            Batalkan
          </button>
        </template>
        <button v-if="canReturn(row)" class="btn btn-sm btn-primary" @click="open('return', row)">
          Kembalikan
        </button>
        <button v-if="canPay(row)" class="btn btn-sm btn-outline-primary" @click="open('pay', row)">
          Terima pembayaran
        </button>
      </template>
    </DataTable>
    <PaginationBar :meta="meta" @change="page = $event" />

    <!-- Serahkan -->
    <ConfirmModal
      :show="modal.type === 'handover'"
      title="Serahkan buku"
      confirm-text="Serahkan"
      :busy="busy"
      @confirm="doHandover"
      @cancel="close"
    >
      <div v-if="modalError" class="alert alert-danger">{{ modalError }}</div>
      <template v-if="modal.loan">
        <p class="mb-1">
          <strong>{{ modal.loan.member?.name }}</strong> ({{
            formatMemberNumber(modal.loan.member?.member_number)
          }})
        </p>
        <ul>
          <li v-for="i in modal.loan.items" :key="i.id">{{ i.book.title }}</li>
        </ul>
        <p class="small text-muted mb-0">
          Tanggal jatuh tempo akan dibentuk otomatis oleh sistem sesuai pengaturan lama pinjam.
        </p>
      </template>
    </ConfirmModal>

    <!-- Batalkan -->
    <ConfirmModal
      :show="modal.type === 'cancel'"
      title="Batalkan pesanan"
      confirm-text="Batalkan pesanan"
      danger
      :busy="busy"
      message="Pesanan ini akan dibatalkan dan stok dikembalikan."
      @confirm="doCancel"
      @cancel="close"
    >
      <div v-if="modalError" class="alert alert-danger">{{ modalError }}</div>
      Pesanan ini akan dibatalkan dan stok dikembalikan. Lanjutkan?
    </ConfirmModal>

    <!-- Kembalikan -->
    <FormModal
      :show="modal.type === 'return'"
      title="Kembalikan buku"
      submit-text="Kembalikan"
      :busy="busy"
      :error="modalError"
      @submit="doReturn"
      @cancel="close"
    >
      <template v-if="modal.loan">
        <p class="mb-2">
          <strong>{{ modal.loan.member?.name }}</strong> · jatuh tempo
          {{ formatDate(modal.loan.due_date) }}
          <span v-if="lateDaysFor(modal.loan.due_date)" class="text-danger">
            (terlambat {{ lateDaysFor(modal.loan.due_date) }} hari)</span
          >
        </p>
        <p class="small text-muted">Pilih buku yang dikembalikan sekarang dan kondisinya.</p>
        <ReturnItemsForm v-model="returnItems" :items="modal.loan.items" />
        <div v-if="preview" class="alert alert-light border mt-3 mb-0 small">
          Perkiraan denda: <strong>{{ formatRupiah(preview.total) }}</strong
          >. Buku rusak atau hilang baru selesai setelah denda dibayar atau buku diganti; denda
          terlambat dihitung sampai hari penyelesaian. Angka final dihitung server.
        </div>
      </template>
    </FormModal>

    <!-- Pembayaran -->
    <ConfirmModal
      :show="modal.type === 'pay'"
      title="Terima pembayaran"
      confirm-text="Terima pembayaran"
      :busy="busy"
      @confirm="doPay"
      @cancel="close"
    >
      <div v-if="modalError" class="alert alert-danger">{{ modalError }}</div>
      <template v-if="modal.loan">
        <p class="mb-1">
          <strong>{{ modal.loan.member?.name }}</strong>
        </p>
        <FineSummary :fines="payLines.fines" />
        <div
          v-for="i in payLines.running"
          :key="i.id"
          class="d-flex justify-content-between border-bottom py-1 small"
        >
          <span>Terlambat (perkiraan sampai hari ini) — {{ i.book.title }}</span
          ><span>{{ formatRupiah(i.running_late_fine) }}</span>
        </div>
        <div class="d-flex justify-content-between fw-bold mt-2">
          <span>Total</span><span>{{ formatRupiah(payLines.total) }}</span>
        </div>
        <p class="small text-muted mt-2 mb-0">
          Uang tunai diterima oleh {{ auth.user?.name }}. Angka final dihitung server.
        </p>
      </template>
    </ConfirmModal>

    <!-- Rincian -->
    <div v-if="modal.type === 'detail' && modal.loan">
      <div class="modal-backdrop fade show"></div>
      <div class="modal fade show d-block" role="dialog" aria-modal="true" style="overflow-y: auto">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">
                Transaksi #{{ modal.loan.id }}
                <StatusBadge type="loan" :value="loanStatusKey(modal.loan)" />
              </h5>
              <button type="button" class="btn-close" aria-label="Tutup" @click="close"></button>
            </div>
            <div class="modal-body">
              <div v-if="modalError" class="alert alert-danger">{{ modalError }}</div>
              <p class="mb-2">
                <strong>{{ modal.loan.member?.name }}</strong> ({{
                  formatMemberNumber(modal.loan.member?.member_number)
                }})<br />
                <span class="small text-muted">
                  Dipesan {{ formatDateTime(modal.loan.reserved_at) }}
                  <template v-if="modal.loan.borrowed_at">
                    · dipinjam {{ formatDate(modal.loan.borrowed_at) }}</template
                  >
                  <template v-if="modal.loan.due_date">
                    · jatuh tempo {{ formatDate(modal.loan.due_date) }}</template
                  >
                  <template v-if="modal.loan.handed_over_by">
                    · diserahkan {{ modal.loan.handed_over_by.name }}</template
                  >
                </span>
              </p>
              <div v-for="it in modal.loan.items" :key="it.id" class="border rounded-3 p-2 mb-2">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                  <strong>{{ it.book.title }}</strong>
                  <span class="small">
                    <template v-if="it.returned_at"
                      >Kembali {{ formatDate(it.returned_at) }} ·
                    </template>
                    <template v-else>Belum dikembalikan</template>
                    <StatusBadge v-if="it.condition" type="condition" :value="it.condition" />
                  </span>
                </div>
                <div v-if="it.settled_at" class="small text-muted">
                  Selesai {{ formatDate(it.settled_at) }} ({{
                    it.settlement === 'replaced' ? 'diganti buku' : 'dibayar'
                  }})
                </div>
                <div v-if="needsSettle(it)" class="small" style="color: #b07a1a">
                  Menunggu penyelesaian · denda terlambat saat ini
                  {{ formatRupiah(it.running_late_fine) }} (masih bertambah per hari)
                </div>
                <div v-if="it.fines?.length" class="mt-1 small">
                  <div v-for="f in it.fines" :key="f.id" class="d-flex justify-content-between">
                    <span
                      >{{ { late: 'Terlambat', damaged: 'Rusak', lost: 'Hilang' }[f.type]
                      }}<span v-if="f.type === 'late'"> ({{ f.late_days }} hari)</span></span
                    >
                    <span
                      >{{ formatRupiah(f.amount) }}
                      <StatusBadge type="fine" :value="f.payment_status"
                    /></span>
                  </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                  <template v-if="needsSettle(it)">
                    <button
                      v-if="it.book.print_status === 'in_print'"
                      class="btn btn-sm btn-outline-primary"
                      :disabled="busy"
                      @click="doReplace(it)"
                    >
                      Terima buku pengganti
                    </button>
                    <span v-else class="small text-muted align-self-center"
                      >Buku tidak diterbitkan lagi, hanya bisa diselesaikan dengan pembayaran.</span
                    >
                  </template>
                  <button
                    v-if="auth.isAdmin && canCorrect(it)"
                    class="btn btn-sm btn-outline-secondary"
                    @click="startCorrect(it)"
                  >
                    Koreksi kondisi
                  </button>
                </div>
              </div>
              <div v-if="modal.loan.total_unpaid_fine > 0" class="fw-bold">
                Denda belum dibayar: {{ formatRupiah(modal.loan.total_unpaid_fine) }}
              </div>
            </div>
            <div class="modal-footer">
              <button class="btn btn-outline-secondary" @click="close">Tutup</button>
              <button
                v-if="canPay(modal.loan)"
                class="btn btn-primary"
                @click="open('pay', modal.loan)"
              >
                Terima pembayaran
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Koreksi kondisi -->
    <FormModal
      :show="!!correcting"
      title="Koreksi kondisi buku"
      :busy="busy"
      :error="modalError"
      @submit="doCorrect"
      @cancel="correcting = null"
    >
      <p>{{ correcting?.book.title }}</p>
      <label for="cc" class="form-label">Kondisi yang benar</label>
      <select id="cc" v-model="newCondition" class="form-select">
        <option v-for="(label, v) in conditionLabel" :key="v" :value="v">{{ label }}</option>
      </select>
    </FormModal>
  </div>
</template>
