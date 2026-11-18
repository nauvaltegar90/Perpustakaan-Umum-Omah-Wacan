<script setup>
import { ref, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import loanService from '@/services/loanService'
import { useDebounce } from '@/composables/useDebounce'
import { formatDate, formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { pickupCountdown } from '@/utils/pickupCountdown'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()

const loans = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const loading = ref(true)
const error = ref('')

const searchInput = ref(route.query.search ? String(route.query.search) : '')
const debouncedSearch = useDebounce(searchInput, 400)
const statusFilter = ref(route.query.status ? String(route.query.status) : '')
const currentPage = ref(1)

// Modal penyerahan buku
const loanToHandover = ref(null)
const handingOver = ref(false)

// Modal pengembalian buku
const returnModalLoan = ref(null)
const returnItemsData = ref([])
const returning = ref(false)
const returnError = ref('')

// Modal pembatalan pesanan
const loanToCancel = ref(null)
const cancelling = ref(false)

// Modal pelunasan denda transaksi
const loanToPay = ref(null)
const paying = ref(false)

// Modal buku pengganti (Fase 2)
const itemToReplace = ref(null)
const replacing = ref(false)

// Modal koreksi kondisi (Admin)
const itemToCorrect = ref(null)
const correctConditionValue = ref('good')
const correcting = ref(false)
const correctError = ref('')

async function loadLoans() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: currentPage.value, per_page: 10 }
    if (debouncedSearch.value.trim()) params.search = debouncedSearch.value.trim()
    if (statusFilter.value) params.status = statusFilter.value

    const res = await loanService.list(params)
    loans.value = res.data?.data || []
    if (res.data?.meta) meta.value = res.data.meta
  } catch (err) {
    error.value = err.response?.data?.message || 'Data transaksi gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

watch([debouncedSearch, statusFilter], () => {
  currentPage.value = 1
  router.replace({
    query: {
      ...(debouncedSearch.value.trim() ? { search: debouncedSearch.value.trim() } : {}),
      ...(statusFilter.value ? { status: statusFilter.value } : {}),
    },
  })
  loadLoans()
})

// Penyerahan buku
function openHandover(loan) {
  loanToHandover.value = loan
}

async function confirmHandover() {
  if (!loanToHandover.value) return
  handingOver.value = true
  try {
    await loanService.handover(loanToHandover.value.id)
    ui.pushToast('success', 'Buku berhasil diserahkan ke anggota. Masa pinjam 7 hari dimulai.')
    loanToHandover.value = null
    await loadLoans()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal menyerahkan buku.')
  } finally {
    handingOver.value = false
  }
}

// Pengembalian buku
function openReturn(loan) {
  returnModalLoan.value = loan
  returnError.value = ''
  // Hanya buku yang belum dikembalikan
  const unreturned = (loan.items || []).filter((item) => !item.returned_at)
  returnItemsData.value = unreturned.map((item) => ({
    loan_item_id: item.id,
    book_title: item.book?.title,
    selected: true,
    condition: 'good',
  }))
}

async function submitReturn() {
  returnError.value = ''
  const selected = returnItemsData.value.filter((i) => i.selected)
  if (selected.length === 0) {
    returnError.value = 'Pilih minimal satu buku yang dikembalikan.'
    return
  }

  returning.value = true
  try {
    const payload = selected.map((i) => ({
      loan_item_id: i.loan_item_id,
      condition: i.condition,
    }))
    await loanService.returnItems(returnModalLoan.value.id, payload)
    ui.pushToast('success', 'Pengembalian buku berhasil dicatat.')
    returnModalLoan.value = null
    await loadLoans()
  } catch (err) {
    returnError.value = err.response?.data?.message || 'Gagal memproses pengembalian buku.'
  } finally {
    returning.value = false
  }
}

// Batalkan pesanan
function openCancel(loan) {
  loanToCancel.value = loan
}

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

// Catat pelunasan denda
function openPay(loan) {
  loanToPay.value = loan
}

async function confirmPay() {
  if (!loanToPay.value) return
  paying.value = true
  try {
    const res = await loanService.pay(loanToPay.value.id)
    const totalPaid = res.data?.total_paid || 0
    ui.pushToast('success', `Pelunasan denda sebesar ${formatRupiah(totalPaid)} berhasil dicatat.`)
    loanToPay.value = null
    await loadLoans()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal mencatat pelunasan denda.')
  } finally {
    paying.value = false
  }
}

// Buku pengganti (Fase 2)
function openReplace(item) {
  itemToReplace.value = item
}

async function confirmReplace() {
  if (!itemToReplace.value) return
  replacing.value = true
  try {
    await loanService.replaceItem(itemToReplace.value.id)
    ui.pushToast('success', 'Buku pengganti berhasil dicatat. Denda buku telah dihapus.')
    itemToReplace.value = null
    await loadLoans()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal mencatat buku pengganti.')
  } finally {
    replacing.value = false
  }
}

// Koreksi kondisi (Admin)
function openCorrect(item) {
  itemToCorrect.value = item
  correctConditionValue.value = item.condition || 'good'
  correctError.value = ''
}

async function submitCorrectCondition() {
  if (!itemToCorrect.value) return
  correcting.value = true
  correctError.value = ''
  try {
    await loanService.correctCondition(itemToCorrect.value.id, correctConditionValue.value)
    ui.pushToast('success', 'Kondisi buku berhasil diperbarui.')
    itemToCorrect.value = null
    await loadLoans()
  } catch (err) {
    correctError.value = err.response?.data?.message || 'Gagal mengoreksi kondisi buku.'
  } finally {
    correcting.value = false
  }
}

onMounted(loadLoans)
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Kelola Transaksi Peminjaman</h1>
        <p class="text-ow-muted mb-0">
          Proses penyerahan buku, penerimaan pengembalian, dan pencatatan pelunasan denda.
        </p>
      </div>
      <button type="button" class="btn btn-sm btn-outline-secondary" @click="loadLoans">
        <i class="bi bi-arrow-clockwise me-1"></i> Perbarui
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="ow-card p-3 mb-4">
      <div class="row g-2">
        <div class="col-12 col-md-7">
          <input
            v-model="searchInput"
            type="search"
            class="form-control form-control-sm"
            placeholder="Cari nama, nomor anggota, atau judul buku..."
          />
        </div>
        <div class="col-12 col-md-5">
          <select v-model="statusFilter" class="form-select form-select-sm">
            <option value="">Semua Status Transaksi</option>
            <option value="reserved">Dipesan (Menunggu Ambil)</option>
            <option value="borrowed">Sedang Dipinjam</option>
            <option value="late">Pinjaman Terlambat</option>
            <option value="returned">Selesai</option>
            <option value="expired">Kadaluarsa</option>
            <option value="cancelled">Dibatalkan</option>
          </select>
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadLoans" />
    <EmptyState v-else-if="loans.length === 0" message="Tidak ada transaksi yang cocok." />

    <!-- Daftar Kartu Transaksi -->
    <div v-else class="d-flex flex-column gap-3">
      <div
        v-for="loan in loans"
        :key="loan.id"
        class="ow-card p-3 p-md-4"
        :style="loan.is_late ? { borderColor: 'var(--ow-danger)', borderWidth: '2px' } : {}"
      >
        <!-- Header Transaksi -->
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <div class="d-flex align-items-center gap-2 mb-1">
              <span class="fw-bold text-ow-primary fs-6">Transaksi #{{ loan.id }}</span>
              <StatusBadge type="loan" :value="loan.status" :late="loan.is_late" />
            </div>

            <div class="small mb-1">
              <strong>{{ loan.member?.name }}</strong>
              <span class="text-ow-muted ms-1">({{ loan.member?.member_number }})</span>
            </div>

            <div class="small text-ow-muted">
              <span>Dipesan: {{ formatDateTime(loan.reserved_at) }}</span>
              <span v-if="loan.status === 'reserved'" class="ms-2 text-primary fw-medium">
                &bull; Batas Ambil: {{ formatDateTime(loan.pickup_deadline) }} ({{
                  pickupCountdown(loan.pickup_deadline)
                }})
              </span>
              <span v-else-if="loan.status === 'borrowed'" class="ms-2">
                &bull; Dipinjam: {{ formatDate(loan.borrowed_at) }} &bull;
                <span :class="loan.is_late ? 'text-danger fw-bold' : 'text-ow-muted'">
                  Jatuh Tempo: {{ formatDate(loan.due_date) }}
                </span>
                <span v-if="loan.handed_over_by" class="ms-1">
                  (Diserahkan oleh: {{ loan.handed_over_by.name }})
                </span>
              </span>
              <span v-else-if="loan.completed_at" class="ms-2">
                &bull; Selesai: {{ formatDate(loan.completed_at) }}
              </span>
            </div>
          </div>

          <!-- Aksi Transaksi Utama di Header -->
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <button
              v-if="loan.status === 'reserved'"
              type="button"
              class="btn btn-sm btn-ow-primary"
              @click="openHandover(loan)"
            >
              <i class="bi bi-box-arrow-up-right me-1"></i> Serahkan Buku
            </button>
            <button
              v-if="loan.status === 'reserved'"
              type="button"
              class="btn btn-sm btn-outline-danger"
              @click="openCancel(loan)"
            >
              Batalkan
            </button>
            <button
              v-if="loan.status === 'borrowed'"
              type="button"
              class="btn btn-sm btn-ow-primary"
              @click="openReturn(loan)"
            >
              <i class="bi bi-arrow-return-left me-1"></i> Terima Pengembalian
            </button>
            <button
              v-if="loan.total_unpaid_fine > 0"
              type="button"
              class="btn btn-sm btn-outline-success"
              @click="openPay(loan)"
            >
              <i class="bi bi-cash-stack me-1"></i> Catat Lunas ({{
                formatRupiah(loan.total_unpaid_fine)
              }})
            </button>
          </div>
        </div>

        <!-- Tabel / Daftar Buku dalam Transaksi -->
        <div class="table-responsive border-top border-ow pt-2">
          <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Judul Buku</th>
                <th>Status Buku</th>
                <th>Kondisi</th>
                <th>Penyelesaian / Denda</th>
                <th class="text-end">Aksi Buku</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in loan.items" :key="item.id">
                <td>
                  <div class="fw-medium">{{ item.book?.title }}</div>
                  <div class="text-ow-muted">{{ item.book?.author }}</div>
                </td>
                <td>
                  <span v-if="!item.returned_at" class="text-ow-muted">
                    {{ loan.status === 'reserved' ? 'Menunggu diambil' : 'Sedang dipinjam' }}
                  </span>
                  <span v-else class="text-success">
                    <i class="bi bi-check-circle me-1"></i>
                    Kembali {{ formatDate(item.returned_at) }}
                  </span>
                </td>
                <td>
                  <StatusBadge v-if="item.condition" type="condition" :value="item.condition" />
                  <span v-else class="text-ow-muted">-</span>
                </td>
                <td>
                  <div v-if="item.returned_at && !item.settled_at" class="text-danger">
                    <span>Menunggu penyelesaian</span>
                    <div v-if="item.running_late_fine > 0" class="small">
                      Denda berjalan: {{ formatRupiah(item.running_late_fine) }}
                    </div>
                  </div>
                  <div v-else-if="item.settled_at" class="text-ow-muted">
                    Selesai ({{ formatDate(item.settled_at) }})
                  </div>
                  <div v-else class="text-ow-muted">-</div>
                </td>
                <td class="text-end text-nowrap">
                  <!-- Tombol Terima Pengganti untuk buku rusak/hilang belum settled -->
                  <button
                    v-if="item.returned_at && !item.settled_at && item.condition !== 'good'"
                    type="button"
                    class="btn btn-sm btn-outline-secondary py-0 px-2 me-1"
                    :disabled="item.book?.print_status === 'out_of_print'"
                    :title="
                      item.book?.print_status === 'out_of_print'
                        ? 'Buku tidak diterbitkan lagi, selesaikan via pembayaran denda'
                        : 'Terima buku pengganti'
                    "
                    @click="openReplace(item)"
                  >
                    Buku Pengganti
                  </button>

                  <!-- Tombol Koreksi Kondisi (Hanya Admin, jika buku sudah kembali) -->
                  <button
                    v-if="auth.isAdmin && item.returned_at"
                    type="button"
                    class="btn btn-sm btn-outline-secondary py-0 px-2"
                    title="Koreksi kondisi fisik buku"
                    @click="openCorrect(item)"
                  >
                    Koreksi
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Banner jika ada denda belum lunas di transaksi -->
        <div
          v-if="loan.total_unpaid_fine > 0"
          class="mt-3 pt-2 d-flex justify-content-between align-items-center text-danger small fw-bold border-top border-ow"
        >
          <span>
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Total denda belum dibayar pada
            transaksi ini:
          </span>
          <span>{{ formatRupiah(loan.total_unpaid_fine) }}</span>
        </div>
      </div>

      <div class="p-3 border-top border-ow bg-white rounded">
        <PaginationBar
          :meta="meta"
          @change="
            (p) => {
              currentPage = p
              loadLoans()
            }
          "
        />
      </div>
    </div>

    <!-- Modal Konfirmasi Penyerahan Buku -->
    <ConfirmModal
      :show="Boolean(loanToHandover)"
      title="Serahkan Buku ke Anggota"
      :loading="handingOver"
      confirm-text="Serahkan Buku"
      @confirm="confirmHandover"
      @cancel="loanToHandover = null"
    >
      <div v-if="loanToHandover">
        <p class="mb-2">
          Serahkan buku kepada anggota <strong>{{ loanToHandover.member?.name }}</strong> ({{
            loanToHandover.member?.member_number
          }})?
        </p>
        <ul class="small text-ow-muted mb-3 ps-3">
          <li v-for="item in loanToHandover.items" :key="item.id">
            {{ item.book?.title }}
          </li>
        </ul>
        <p class="small text-ow-muted mb-0">Masa peminjaman selama 7 hari akan dimulai hari ini.</p>
      </div>
    </ConfirmModal>

    <!-- Modal Form Terima Pengembalian Buku -->
    <FormModal
      :show="Boolean(returnModalLoan)"
      title="Terima Pengembalian Buku"
      submit-text="Simpan Pengembalian"
      :loading="returning"
      size="modal-lg"
      @submit="submitReturn"
      @close="returnModalLoan = null"
    >
      <div v-if="returnError" class="alert alert-danger py-2 small mb-3">
        {{ returnError }}
      </div>
      <p class="small text-ow-muted mb-3">
        Pilih buku yang dikembalikan oleh anggota serta periksa kondisi fisik buku:
      </p>

      <div class="table-responsive">
        <table class="table table-bordered align-middle small mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 40px" class="text-center">Pilih</th>
              <th>Judul Buku</th>
              <th style="width: 180px">Kondisi Buku</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in returnItemsData" :key="item.loan_item_id">
              <td class="text-center">
                <input
                  :id="`check_${item.loan_item_id}`"
                  v-model="item.selected"
                  type="checkbox"
                  class="form-check-input"
                />
              </td>
              <td>
                <label :for="`check_${item.loan_item_id}`" class="fw-medium mb-0 cursor-pointer">
                  {{ item.book_title }}
                </label>
              </td>
              <td>
                <select
                  v-model="item.condition"
                  class="form-select form-select-sm"
                  :disabled="!item.selected"
                >
                  <option value="good">Baik</option>
                  <option value="damaged">Rusak</option>
                  <option value="lost">Hilang</option>
                </select>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </FormModal>

    <!-- Modal Konfirmasi Batalkan Pesanan -->
    <ConfirmModal
      :show="Boolean(loanToCancel)"
      title="Batalkan Pesanan"
      message="Apakah kamu yakin ingin membatalkan pesanan buku ini? Stok buku akan segera dikembalikan ke katalog."
      confirm-text="Ya, Batalkan"
      danger
      :loading="cancelling"
      @confirm="confirmCancel"
      @cancel="loanToCancel = null"
    />

    <!-- Modal Konfirmasi Pelunasan Denda -->
    <ConfirmModal
      :show="Boolean(loanToPay)"
      title="Catat Pelunasan Denda"
      :loading="paying"
      confirm-text="Catat Lunas"
      @confirm="confirmPay"
      @cancel="loanToPay = null"
    >
      <div v-if="loanToPay">
        <p class="mb-2">
          Catat pelunasan denda tunai untuk transaksi
          <strong>#{{ loanToPay.id }}</strong> anggota <strong>{{ loanToPay.member?.name }}</strong
          >?
        </p>
        <div class="p-3 bg-light rounded text-center my-3">
          <div class="small text-ow-muted">Total Pembayaran</div>
          <div class="h4 mb-0 text-danger fw-bold">
            {{ formatRupiah(loanToPay.total_unpaid_fine) }}
          </div>
        </div>
        <p class="small text-ow-muted mb-0">
          Seluruh denda pada transaksi ini akan ditandai lunas.
        </p>
      </div>
    </ConfirmModal>

    <!-- Modal Konfirmasi Buku Pengganti (Fase 2) -->
    <ConfirmModal
      :show="Boolean(itemToReplace)"
      title="Terima Buku Pengganti"
      :loading="replacing"
      confirm-text="Terima Pengganti"
      @confirm="confirmReplace"
      @cancel="itemToReplace = null"
    >
      <div v-if="itemToReplace">
        <p class="mb-2">
          Terima buku pengganti untuk <strong>{{ itemToReplace.book?.title }}</strong
          >?
        </p>
        <p class="small text-ow-muted mb-0">
          Denda kerusakan/kehilangan akan dihapus (waived) dan stok buku akan disesuaikan. Denda
          keterlambatan jika ada tetap berlaku.
        </p>
      </div>
    </ConfirmModal>

    <!-- Modal Form Koreksi Kondisi (Admin) -->
    <FormModal
      :show="Boolean(itemToCorrect)"
      :title="`Koreksi Kondisi — ${itemToCorrect?.book?.title}`"
      submit-text="Simpan Koreksi"
      :loading="correcting"
      @submit="submitCorrectCondition"
      @close="itemToCorrect = null"
    >
      <div v-if="correctError" class="alert alert-danger py-2 small mb-3">
        {{ correctError }}
      </div>
      <div class="mb-3">
        <label class="form-label">Kondisi Fisik Baru</label>
        <select v-model="correctConditionValue" class="form-select" required>
          <option value="good">Baik</option>
          <option value="damaged">Rusak</option>
          <option value="lost">Hilang</option>
        </select>
        <div class="form-text">
          Koreksi hanya dapat dilakukan jika denda buku ini belum dibayar.
        </div>
      </div>
    </FormModal>
  </div>
</template>
