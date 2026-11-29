<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import * as loanService from '@/services/loanService'
import * as fineService from '@/services/fineService'
import * as libraryInfo from '@/services/libraryInfoService'
import { useCancelLoan } from '@/composables/useCancelLoan'
import PageHeader from '@/components/PageHeader.vue'
import KeyFigure from '@/components/KeyFigure.vue'
import LoanCard from '@/components/LoanCard.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import { formatDateTimeShort, formatDateShort, formatTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { errorText } from '@/utils/labels'
import { dueText, daysUntil } from '@/utils/daysUntil'

const auth = useAuthStore()
// Dipakai di tengah kalimat ("Bawa kartu pelajar saat ..."), jadi bukan label daftar pilihan.
const cardInSentence = { ktp: 'KTP', student_card: 'kartu pelajar', kia: 'KIA', other: 'paspor atau SIM' }
const cardName = computed(
  () => cardInSentence[auth.user?.member?.identity_type] ?? 'kartu identitasmu',
)
const loans = ref([])
const quota = ref(null)
const unpaid = ref(0)
const hours = ref(null)
const loading = ref(true)
const error = ref('')

const now = ref(Date.now())
let timer
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60000)))
onUnmounted(() => clearInterval(timer))

async function load() {
  error.value = ''
  try {
    const [l, q, f] = await Promise.all([
      loanService.myLoans({ group: 'active', per_page: 20 }),
      loanService.myQuota(),
      fineService.myFines(),
    ])
    loans.value = l.data
    quota.value = q
    unpaid.value = f.total_unpaid ?? 0
  } catch (e) {
    error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)
onMounted(async () => {
  try {
    hours.value = await libraryInfo.get()
  } catch {
    hours.value = null
  }
})

const cancel = useCancelLoan(load)

const firstName = computed(() => (auth.user?.name ?? '').split(/\s+/)[0])
const reserved = computed(() =>
  loans.value
    .filter((l) => l.status === 'reserved')
    .sort((a, b) => a.pickup_deadline.localeCompare(b.pickup_deadline)),
)
const borrowed = computed(() =>
  loans.value
    .filter((l) => l.status === 'borrowed')
    .sort((a, b) => (a.due_date ?? '').localeCompare(b.due_date ?? '')),
)
const late = computed(() => borrowed.value.filter((l) => l.is_late))
const bookCount = (list) => list.reduce((n, l) => n + l.items.length, 0)

// Satu kalimat keadaan: hal paling mendesak lebih dulu.
const lede = computed(() => {
  if (late.value.length)
    return `${bookCount(late.value)} buku terlambat dikembalikan. Kembalikan ke meja petugas secepatnya supaya dendanya berhenti bertambah.`
  if (unpaid.value > 0)
    return `Ada denda ${formatRupiah(unpaid.value)}. Lunasi di meja petugas supaya bisa memesan lagi.`
  if (reserved.value.length) {
    const n = bookCount(reserved.value)
    return `${n} buku sudah disiapkan. Ambil sebelum ${formatDateTimeShort(reserved.value[0].pickup_deadline)}.`
  }
  if (borrowed.value.length)
    return `Batas kembali terdekat ${formatDateShort(borrowed.value[0].due_date)}, ${dueText(borrowed.value[0].due_date)}.`
  return 'Belum ada buku yang kamu pesan atau pinjam. Cari bacaan di katalog, lalu ambil di meja petugas.'
})

// Angka kedua: tenggat terdekat yang harus diperhatikan.
const nextDeadline = computed(() => {
  if (late.value.length)
    return {
      value: `${-daysUntil(late.value[0].due_date)} hari`,
      label: 'Lewat batas kembali',
      tone: 'bata',
      note: `Batasnya ${formatDateShort(late.value[0].due_date)}`,
    }
  if (reserved.value.length)
    return {
      value: formatDateShort(reserved.value[0].pickup_deadline),
      label: 'Batas ambil terdekat',
      tone: 'tarum',
      note: `Paling lambat pukul ${formatDateTimeShort(reserved.value[0].pickup_deadline).split(', ')[1]}`,
    }
  if (borrowed.value.length)
    return { value: formatDateShort(borrowed.value[0].due_date), label: 'Batas kembali terdekat', tone: 'ink', note: dueText(borrowed.value[0].due_date) }
  return null
})

const remaining = computed(() => (quota.value ? Math.max(0, quota.value.max - quota.value.active) : 0))
</script>

<template>
  <div>
    <PageHeader :title="firstName ? `Halo, ${firstName}` : 'Beranda'">
      <template v-if="!loading && !error" #lede>{{ lede }}</template>
      <template #actions>
        <RouterLink to="/member/catalog" class="btn btn-primary">
          <i class="bi bi-search" aria-hidden="true"></i>Cari buku
        </RouterLink>
      </template>
    </PageHeader>

    <section v-if="auth.needsIdentityCheck" class="ow-idnote" aria-labelledby="idnote-title">
      <i class="bi bi-person-vcard ow-idnote__icon" aria-hidden="true"></i>
      <div>
        <h2 id="idnote-title" class="ow-idnote__title">Bawa {{ cardName }} saat mengambil buku</h2>
        <p class="ow-idnote__text">
          Kamu sudah bisa memesan. Pada peminjaman pertama, petugas akan mencocokkan nama di kartu
          dengan akunmu ({{ auth.user.member.member_number }}). Cukup sekali, setelah itu tidak
          ditanya lagi.
        </p>
      </div>
    </section>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <template v-else>
      <section class="ow-figs" aria-label="Ringkasan">
        <KeyFigure
          v-if="quota"
          :value="quota.active"
          :of="quota.max"
          meter
          tone="tarum"
          label="Buku aktif"
        >
          {{ remaining > 0 ? `Bisa pesan ${remaining} buku lagi.` : 'Kuota penuh. Kembalikan buku dulu untuk memesan lagi.' }}
        </KeyFigure>

        <KeyFigure
          v-if="nextDeadline"
          :value="nextDeadline.value"
          :label="nextDeadline.label"
          :tone="nextDeadline.tone"
          size="md"
        >
          {{ nextDeadline.note }}
        </KeyFigure>

        <KeyFigure
          v-if="unpaid > 0"
          :value="unpaid"
          :format="formatRupiah"
          tone="bata"
          size="md"
          label="Denda belum dibayar"
        >
          <RouterLink to="/member/fines">Lihat rincian</RouterLink>
        </KeyFigure>
        <KeyFigure
          v-else-if="hours"
          :value="`${formatTime(hours.opening_time)}–${formatTime(hours.closing_time)}`"
          size="md"
          label="Meja petugas buka"
        >
          Ambil dan kembalikan buku pada jam ini.
        </KeyFigure>
      </section>

      <section v-if="loans.length" class="mt-5">
        <div class="ow-sectionhead">
          <h2 class="h4 mb-0">Pesanan dan pinjaman aktif</h2>
          <RouterLink :to="{ name: 'member-history' }">Lihat riwayat</RouterLink>
        </div>
        <div class="ow-loanlist">
          <LoanCard
            v-for="l in [...late, ...reserved, ...borrowed.filter((b) => !b.is_late)]"
            :key="l.id"
            :loan="l"
            :now="now"
            @cancel="cancel.ask"
          />
        </div>
      </section>

      <section v-else class="ow-empty mt-5">
        <h2 class="h4">Mulai dari katalog</h2>
        <p>
          Pilih buku yang tersedia, tekan Pesan, lalu ambil di meja petugas sebelum batas ambil.
          Kamu bisa memegang sampai {{ quota?.max ?? 3 }} buku sekaligus.
        </p>
        <RouterLink to="/member/catalog" class="btn btn-outline-primary">Buka katalog</RouterLink>
      </section>
    </template>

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
.ow-idnote {
  display: flex;
  gap: 0.9rem;
  align-items: flex-start;
  margin-bottom: 1.5rem;
  padding: 1rem 1.15rem;
  border: 1px solid var(--ow-soga);
  border-left-width: 4px;
  border-radius: 10px;
  background: #fbf6f0;
}
.ow-idnote__icon {
  font-size: 1.6rem;
  line-height: 1;
  color: var(--ow-soga);
}
.ow-idnote__title {
  font-family: var(--ow-font-ui);
  font-size: 1rem;
  font-weight: 700;
  margin: 0 0 0.2rem;
}
.ow-idnote__text {
  margin: 0;
  color: var(--ow-ink-soft);
  font-size: 0.925rem;
}
.ow-figs {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.75rem 2.5rem;
  padding: 1.5rem 0;
  border-block: 1px solid var(--ow-line);
}
@media (max-width: 575.98px) {
  .ow-figs {
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem 1.25rem;
    padding: 1.25rem 0;
  }
  .ow-figs > :nth-child(3) {
    grid-column: 1 / -1;
  }
}
.ow-sectionhead {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0.25rem 1rem;
  margin-bottom: 1rem;
}
.ow-loanlist {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 440px), 1fr));
  gap: 1rem;
  align-items: start;
}
.ow-empty {
  max-width: 56ch;
}
.ow-empty p {
  color: var(--ow-ink-soft);
}
</style>
