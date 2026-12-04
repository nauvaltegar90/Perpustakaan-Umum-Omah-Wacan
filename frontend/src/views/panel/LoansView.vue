<script setup>
import { ref, reactive, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import * as loanService from '@/services/loanService'
import * as settingService from '@/services/settingService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useDebounce } from '@/composables/useDebounce'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StaffLoanRow from '@/components/StaffLoanRow.vue'
import LoanTimeline from '@/components/LoanTimeline.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import SearchFilterBar from '@/components/SearchFilterBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import ReturnItemsForm from '@/components/ReturnItemsForm.vue'
import FineSummary from '@/components/FineSummary.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import { formatDate } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { loanStatusKey, errorText, formatMemberNumber, identityOptions } from '@/utils/labels'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()

const tabs = computed(() => [
  { value: 'reserved', label: 'Dipesan', count: ui.counts.pending_pickup },
  { value: 'borrowed', label: 'Dipinjam' },
  { value: 'late', label: 'Terlambat', count: ui.counts.late, late: true },
  { value: 'returned', label: 'Selesai' },
  { value: '', label: 'Semua' },
])
const validTabs = ['reserved', 'borrowed', 'late', 'returned', '']
const initial = validTabs.includes(route.query.status) ? route.query.status : 'reserved'

const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '', status: initial })
watch(debounced, (v) => (filters.search = v))
const { items, meta, loading, error, page, load } = usePaginatedList(loanService.list, filters, 10)

// Tab ikut tersimpan di alamat, supaya tautan dari Beranda panel membuka tab yang benar.
watch(
  () => filters.status,
  (s) => router.replace({ query: { ...route.query, status: s || undefined, open: undefined } }),
)

const now = ref(Date.now())
let timer
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60000)))
onUnmounted(() => clearInterval(timer))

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

// okMessage boleh berupa fungsi dari hasil API, agar notifikasi menyebut hasil nyatanya.
async function run(fn, okMessage) {
  busy.value = true
  modalError.value = ''
  try {
    const res = await fn()
    ui.pushToast('success', typeof okMessage === 'function' ? okMessage(res) : okMessage)
    await load()
    ui.loadCounts(true)
    return res
  } catch (e) {
    if (!e.handled) modalError.value = errorText(e)
    return null
  } finally {
    busy.value = false
  }
}

// Anggota yang daftar sendiri: kartu identitas dicek sekali, saat buku pertama diserahkan.
const idCheck = reactive({ type: '', checked: false })
const needsIdCheck = computed(
  () => modal.type === 'handover' && modal.loan?.member?.identity_verified === false,
)
watch(
  () => modal.loan,
  (l) => Object.assign(idCheck, { type: l?.member?.identity_type ?? '', checked: false }),
)

// Kode pengambilan dari anggota. Petugas tidak bisa melihat kodenya; hanya mencocokkan.
const pickup = reactive({ code: '', skipped: false })
const pickupReady = computed(
  () => pickup.skipped || pickup.code.replace(/[^a-z0-9]/gi, '').length >= 4,
)
const handoverBlocked = computed(
  () => !pickupReady.value || (needsIdCheck.value && (!idCheck.type || !idCheck.checked)),
)
watch(
  () => modal.type,
  async (t) => {
    if (t !== 'handover') return
    Object.assign(pickup, { code: '', skipped: false })
    await nextTick()
    document.getElementById('pcode')?.focus()
  },
)
// Alat pemindai QR/barcode mengetik kode lalu menekan Enter.
function handoverOnEnter() {
  if (!handoverBlocked.value && !busy.value) doHandover()
}

async function doHandover() {
  const name = modal.loan.member?.name
  const payload = {
    ...(pickup.skipped ? { pickup_code_skipped: true } : { pickup_code: pickup.code.trim() }),
    ...(needsIdCheck.value
      ? { identity_type: idCheck.type, identity_checked: idCheck.checked }
      : {}),
  }
  if (
    await run(
      () => loanService.handover(modal.loan.id, payload),
      (loan) => `Buku diserahkan ke ${name}. Batas kembali ${formatDate(loan.due_date)}.`,
    )
  )
    close()
}
async function doCancel() {
  if (await run(() => loanService.cancel(modal.loan.id), 'Pesanan dibatalkan. Stok buku dikembalikan.'))
    close()
}
const returnItems = ref([])
async function doReturn() {
  if (!returnItems.value.length) {
    modalError.value = 'Centang minimal satu buku yang dikembalikan.'
    return
  }
  const n = returnItems.value.length
  if (
    await run(
      () => loanService.returnItems(modal.loan.id, returnItems.value),
      (loan) =>
        loan.status === 'returned'
          ? `${n} buku diterima. Transaksi selesai.`
          : `${n} buku diterima. Masih ada buku yang belum selesai.`,
    )
  )
    close()
}
async function doPay() {
  const res = await run(
    () => loanService.pay(modal.loan.id),
    (r) => `Pembayaran ${formatRupiah(r.total_paid)} diterima.`,
  )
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

const lede = computed(() => {
  const p = ui.counts.pending_pickup
  const l = ui.counts.late
  const parts = []
  if (p) parts.push(`${p} pesanan menunggu diambil`)
  if (l) parts.push(`${l} pinjaman terlambat`)
  return parts.length
    ? `${parts.join(', ')}. Cari berdasarkan nama, nomor anggota, atau judul buku.`
    : 'Tidak ada pesanan yang menunggu. Cari berdasarkan nama, nomor anggota, atau judul buku.'
})
const emptyText = computed(
  () =>
    ({
      reserved: 'Tidak ada pesanan yang menunggu diambil.',
      borrowed: 'Tidak ada buku yang sedang dipinjam.',
      late: 'Tidak ada pinjaman yang terlambat.',
      returned: 'Belum ada transaksi yang selesai.',
    })[filters.status] ?? 'Belum ada transaksi.',
)
</script>

<template>
  <div>
    <PageHeader title="Peminjaman" card :crumbs="[{ label: 'Panel', to: '/panel/dashboard' }, { label: 'Peminjaman' }]">
      <template #lede>{{ lede }}</template>
    </PageHeader>

    <div class="ow-tabs mb-3" role="group" aria-label="Status transaksi">
      <button
        v-for="t in tabs"
        :key="t.label"
        type="button"
        class="ow-chip"
        :class="{ active: filters.status === t.value }"
        :aria-pressed="filters.status === t.value"
        @click="filters.status = t.value"
      >
        {{ t.label }}
        <span v-if="t.count" class="ow-tabcount" :class="{ 'is-late': t.late }">{{ t.count }}</span>
      </button>
    </div>
    <SearchFilterBar v-model="search" placeholder="Cari nama, nomor anggota, atau judul" />

    <LoadingSpinner v-if="loading && !items.length" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <p v-else-if="!items.length" class="ow-empty">{{ search ? 'Tidak ada transaksi yang cocok dengan pencarian.' : emptyText }}</p>
    <div v-else class="ow-rows" :class="{ 'is-loading': loading }">
      <StaffLoanRow v-for="row in items" :key="row.id" :loan="row" :now="now">
        <template #actions>
          <template v-if="row.status === 'reserved'">
            <button class="btn btn-sm btn-primary" @click="open('handover', row)">Serahkan</button>
          </template>
          <button v-if="canReturn(row)" class="btn btn-sm btn-primary" @click="open('return', row)">
            Terima kembali
          </button>
          <button v-if="canPay(row)" class="btn btn-sm btn-outline-primary" @click="open('pay', row)">
            Terima pembayaran
          </button>
          <button class="btn btn-sm btn-outline-secondary" @click="openDetail(row)">Rincian</button>
        </template>
      </StaffLoanRow>
    </div>
    <PaginationBar :meta="meta" @change="page = $event" />

    <!-- Serahkan -->
    <ConfirmModal
      :show="modal.type === 'handover'"
      title="Serahkan buku"
      confirm-text="Serahkan"
      :busy="busy"
      :confirm-disabled="handoverBlocked"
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
        <fieldset class="ow-pickcheck">
          <legend>Kode pengambilan</legend>
          <label for="pcode" class="form-label">
            Minta anggota menyebutkan atau menunjukkan kode di halaman pesanannya.
          </label>
          <input
            id="pcode"
            v-model="pickup.code"
            class="form-control ow-pickcheck__input"
            placeholder="OW-XXXX"
            maxlength="20"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            :disabled="pickup.skipped"
            @keydown.enter.prevent="handoverOnEnter"
          />
          <div class="form-check mt-2">
            <input id="pskip" v-model="pickup.skipped" type="checkbox" class="form-check-input" />
            <label for="pskip" class="form-check-label">
              Anggota tidak membawa kode. Pesanan ini sudah saya cek lewat akun anggota.
            </label>
          </div>
          <p v-if="pickup.skipped" class="ow-pickcheck__note">
            Penyerahan tanpa kode dicatat atas nama Anda.
          </p>
        </fieldset>
        <fieldset v-if="needsIdCheck" class="ow-idcheck">
          <legend>Cek kartu identitas</legend>
          <p>
            Anggota ini mendaftar sendiri lewat web. Minta kartu identitas atas nama
            <strong>{{ modal.loan.member?.name }}</strong> sebelum menyerahkan buku. Cukup sekali.
          </p>
          <label for="idtype" class="form-label">Kartu yang ditunjukkan</label>
          <select id="idtype" v-model="idCheck.type" class="form-select mb-2">
            <option value="" disabled>Pilih jenis kartu</option>
            <option v-for="o in identityOptions" :key="o.value" :value="o.value">
              {{ o.label }}
            </option>
          </select>
          <div class="form-check">
            <input id="idok" v-model="idCheck.checked" type="checkbox" class="form-check-input" />
            <label for="idok" class="form-check-label">
              Nama di kartu sudah saya cocokkan dengan nama anggota.
            </label>
          </div>
        </fieldset>
        <p class="small text-muted mb-0">
          Batas kembali dihitung otomatis dari lama pinjam di Pengaturan. Penyerahan tidak bisa
          diurungkan.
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
      @confirm="doCancel"
      @cancel="close"
    >
      <div v-if="modalError" class="alert alert-danger">{{ modalError }}</div>
      Pesanan {{ modal.loan?.member?.name }} akan dibatalkan dan bukunya kembali tersedia.
      Pembatalan tidak bisa diurungkan.
    </ConfirmModal>

    <!-- Terima kembali -->
    <FormModal
      :show="modal.type === 'return'"
      title="Terima buku kembali"
      submit-text="Terima kembali"
      :busy="busy"
      :error="modalError"
      @submit="doReturn"
      @cancel="close"
    >
      <template v-if="modal.loan">
        <p class="mb-1">
          <strong>{{ modal.loan.member?.name }}</strong>, batas kembali
          {{ formatDate(modal.loan.due_date) }}
          <span v-if="lateDaysFor(modal.loan.due_date)" class="text-danger fw-semibold">
            (terlambat {{ lateDaysFor(modal.loan.due_date) }} hari)</span
          >
        </p>
        <p class="small text-muted">Centang buku yang dikembalikan sekarang, lalu pilih kondisinya.</p>
        <ReturnItemsForm v-model="returnItems" :items="modal.loan.items" />
        <div v-if="preview" class="ow-preview">
          <span>Perkiraan denda</span>
          <strong>{{ formatRupiah(preview.total) }}</strong>
          <p class="small text-muted mb-0">
            Buku rusak atau hilang baru selesai setelah denda dibayar atau buku diganti; denda
            terlambat dihitung sampai hari penyelesaian. Angka final dihitung server.
          </p>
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
          <span>Terlambat, perkiraan sampai hari ini: {{ i.book.title }}</span
          ><span>{{ formatRupiah(i.running_late_fine) }}</span>
        </div>
        <div class="d-flex justify-content-between fw-bold mt-2">
          <span>Total</span><span>{{ formatRupiah(payLines.total) }}</span>
        </div>
        <p class="small text-muted mt-2 mb-0">
          Uang tunai diterima oleh {{ auth.user?.name }}. Angka final dihitung server, dan
          pembayaran tidak bisa diurungkan.
        </p>
      </template>
    </ConfirmModal>

    <!-- Rincian -->
    <div v-if="modal.type === 'detail' && modal.loan">
      <div class="modal-backdrop fade show"></div>
      <div class="modal fade show d-block" role="dialog" aria-modal="true" style="overflow-y: auto" @click.self="close">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title d-flex align-items-center gap-2">
                Transaksi {{ modal.loan.id }}
                <StatusBadge type="loan" :value="loanStatusKey(modal.loan)" />
              </h5>
              <button type="button" class="btn-close" aria-label="Tutup" @click="close"></button>
            </div>
            <div class="modal-body">
              <div v-if="modalError" class="alert alert-danger">{{ modalError }}</div>
              <p class="mb-3">
                <strong>{{ modal.loan.member?.name }}</strong>
                <span class="text-muted">
                  {{ formatMemberNumber(modal.loan.member?.member_number) }}</span
                >
              </p>
              <LoanTimeline :loan="modal.loan" class="mb-4" />
              <div v-for="it in modal.loan.items" :key="it.id" class="ow-ditem">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                  <strong class="ow-ditem__title">{{ it.book.title }}</strong>
                  <span class="small d-flex align-items-center gap-2">
                    <template v-if="it.returned_at">Kembali {{ formatDate(it.returned_at) }}</template>
                    <template v-else>Belum dikembalikan</template>
                    <StatusBadge v-if="it.condition" type="condition" :value="it.condition" />
                  </span>
                </div>
                <div v-if="it.settled_at" class="small text-muted">
                  Selesai {{ formatDate(it.settled_at) }} ({{
                    it.settlement === 'replaced' ? 'diganti buku' : 'dibayar'
                  }})
                </div>
                <div v-if="needsSettle(it)" class="small fw-semibold" style="color: var(--ow-soga)">
                  Menunggu penyelesaian. Denda terlambat saat ini
                  {{ formatRupiah(it.running_late_fine) }}, masih bertambah per hari.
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
              <div v-if="modal.loan.total_unpaid_fine > 0" class="fw-bold mt-3">
                Denda belum dibayar: {{ formatRupiah(modal.loan.total_unpaid_fine) }}
              </div>
            </div>
            <div class="modal-footer">
              <button
                v-if="modal.loan.status === 'reserved'"
                class="btn btn-outline-danger me-auto"
                @click="open('cancel', modal.loan)"
              >
                Batalkan pesanan
              </button>
              <button class="btn btn-outline-secondary" @click="close">Tutup</button>
              <button
                v-if="modal.loan.status === 'reserved'"
                class="btn btn-primary"
                @click="open('handover', modal.loan)"
              >
                Serahkan
              </button>
              <button
                v-if="canReturn(modal.loan)"
                class="btn btn-primary"
                @click="open('return', modal.loan)"
              >
                Terima kembali
              </button>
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

<style scoped>
.ow-idcheck {
  margin: 0.25rem 0 1rem;
  padding: 0.9rem 1rem;
  border: 1px solid var(--ow-soga);
  border-left-width: 4px;
  border-radius: 8px;
  background: #fbf6f0;
}
/* float membuat legend masuk ke dalam kotak, tidak memotong garis tepi. */
.ow-idcheck legend {
  float: left;
  width: 100%;
  padding: 0;
  font-size: 1rem;
  font-weight: 700;
  color: var(--ow-soga);
  margin-bottom: 0.35rem;
}
.ow-pickcheck {
  margin: 0.25rem 0 1rem;
  padding: 0.9rem 1rem;
  border: 1px solid var(--ow-tarum);
  border-left-width: 4px;
  border-radius: 8px;
  background: var(--ow-tarum-tint);
}
.ow-pickcheck legend {
  float: left;
  width: 100%;
  padding: 0;
  font-size: 1rem;
  font-weight: 700;
  color: var(--ow-tarum);
  margin-bottom: 0.35rem;
}
.ow-pickcheck .form-label {
  clear: both;
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
}
.ow-pickcheck__input {
  max-width: 14rem;
  font-family: var(--ow-font-display);
  font-size: 1.25rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.ow-pickcheck__input::placeholder {
  font-weight: 400;
  letter-spacing: 0.04em;
}
.ow-pickcheck__note {
  margin: 0.4rem 0 0;
  font-size: 0.85rem;
  color: var(--ow-soga);
  font-weight: 600;
}
.ow-idcheck p {
  clear: both;
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
  margin-bottom: 0.75rem;
}
.ow-tabcount {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 1.4rem;
  height: 1.4rem;
  margin-left: 0.3rem;
  padding: 0 0.35rem;
  border-radius: 999px;
  background: var(--ow-tarum-tint);
  color: var(--ow-tarum);
  font-size: 0.75rem;
  font-weight: 700;
}
.ow-tabcount.is-late {
  background: #f5e3df;
  color: var(--ow-bata);
}
.ow-rows {
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  overflow: hidden;
  transition: opacity 0.15s ease;
}
.ow-rows > :last-child {
  border-bottom: 0;
}
.ow-rows.is-loading {
  opacity: 0.6;
}
.ow-empty {
  padding: 2.5rem 0;
  color: var(--ow-ink-soft);
}
.ow-preview {
  margin-top: 1rem;
  padding: 0.85rem 1rem;
  border-radius: 8px;
  background: var(--ow-paper);
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 0.25rem 1rem;
  align-items: baseline;
}
.ow-preview strong {
  font-family: var(--ow-font-display);
  font-size: 1.35rem;
}
.ow-preview p {
  grid-column: 1 / -1;
}
.ow-ditem {
  padding: 0.75rem 0;
  border-top: 1px solid var(--ow-line);
}
.ow-ditem__title {
  font-family: var(--ow-font-display);
}
</style>
