<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import BookCover from './BookCover.vue'
import StatusBadge from './StatusBadge.vue'
import LoanTimeline from './LoanTimeline.vue'
import FineSummary from './FineSummary.vue'
import PickupCode from './PickupCode.vue'
import { loanStatusKey } from '@/utils/labels'
import { formatDate } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { pickupCountdown } from '@/utils/pickupCountdown'
import { dueText } from '@/utils/daysUntil'

/*
 * Satu transaksi milik anggota. Judul kartu menyebut apa yang harus dilakukan
 * ("Ambil di meja petugas", "Kembalikan 4 hari lagi"), bukan sekadar nomor.
 */
const props = defineProps({
  loan: { type: Object, required: true },
  now: { type: Number, default: () => Date.now() },
})
defineEmits(['cancel'])

const key = computed(() => loanStatusKey(props.loan))
const closed = computed(() => ['returned', 'expired', 'cancelled'].includes(props.loan.status))
const countdown = computed(() => pickupCountdown(props.loan.pickup_deadline, props.now))

const headline = computed(() => {
  const l = props.loan
  switch (key.value) {
    case 'reserved':
      return countdown.value.expired ? 'Batas ambil sudah lewat' : 'Ambil di meja petugas'
    case 'late':
      return `Kembalikan segera, ${dueText(l.due_date)}`
    case 'borrowed': {
      const t = dueText(l.due_date)
      return t === 'hari ini' || t === 'besok' ? `Kembalikan ${t}` : `Kembalikan dalam ${t.replace(' lagi', '')}`
    }
    case 'returned':
      return `Selesai ${formatDate(l.completed_at)}`
    case 'expired':
      return 'Tidak diambil sampai batas waktu'
    case 'cancelled':
      return 'Pesanan dibatalkan'
    default:
      return ''
  }
})

const fines = computed(() => props.loan.items.flatMap((i) => i.fines || []))
const showItemState = computed(() => ['borrowed', 'returned'].includes(props.loan.status))

function itemState(it) {
  if (!it.returned_at) return 'Belum dikembalikan'
  if (it.condition && it.condition !== 'good' && !it.settled_at) return 'Menunggu penyelesaian'
  return 'Sudah dikembalikan'
}
</script>

<template>
  <article class="ow-loan" :class="{ 'is-late': key === 'late', 'is-closed': closed }">
    <header class="ow-loan__head">
      <div class="min-w-0">
        <h3 class="ow-loan__title">{{ headline }}</h3>
        <p class="ow-loan__sub">Pesanan nomor {{ loan.id }}, {{ loan.items.length }} buku</p>
      </div>
      <StatusBadge type="loan" :value="key" />
    </header>

    <ul class="ow-loan__books">
      <li v-for="it in loan.items" :key="it.id" class="ow-loan__book">
        <div class="ow-loan__cover">
          <BookCover
            :title="it.book.title"
            :author="it.book.author"
            :category-id="it.book.category_id"
            :src="it.book.cover_url"
          />
        </div>
        <div class="ow-loan__bookbody">
          <RouterLink :to="{ name: 'member-book-detail', params: { id: it.book.id } }" class="ow-loan__booktitle">{{
            it.book.title
          }}</RouterLink>
          <span class="ow-loan__author">{{ it.book.author }}</span>
          <span v-if="showItemState" class="ow-loan__itemstate">
            {{ itemState(it) }}
            <StatusBadge v-if="it.condition" type="condition" :value="it.condition" />
          </span>
          <span
            v-if="key === 'late' && !it.returned_at && it.running_late_fine > 0"
            class="ow-loan__warn"
            >Denda berjalan {{ formatRupiah(it.running_late_fine) }}, bertambah tiap hari</span
          >
          <span
            v-else-if="it.returned_at && it.condition && it.condition !== 'good' && !it.settled_at"
            class="ow-loan__warn"
            >Selesaikan di meja petugas: bayar denda atau ganti dengan buku yang sama</span
          >
        </div>
      </li>
    </ul>

    <PickupCode
      v-if="loan.status === 'reserved' && loan.pickup_code && !countdown.expired"
      :code="loan.pickup_code"
    />

    <LoanTimeline :loan="loan" class="ow-loan__tl" />

    <div v-if="fines.length" class="ow-loan__fines">
      <p class="ow-loan__fineshead">Denda</p>
      <FineSummary :fines="fines" />
    </div>

    <footer v-if="loan.status === 'reserved'" class="ow-loan__foot">
      <p class="ow-loan__countdown" :class="{ 'is-expired': countdown.expired }">
        {{ countdown.expired ? 'Pesanan akan dibatalkan otomatis.' : `${countdown.text} untuk mengambil.` }}
      </p>
      <button type="button" class="btn btn-sm btn-outline-danger" @click="$emit('cancel', loan)">
        Batalkan pesanan
      </button>
    </footer>
  </article>
</template>

<style scoped>
.ow-loan {
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  padding: 1.15rem 1.25rem 1.25rem;
}
.ow-loan.is-late {
  border-color: var(--ow-bata);
  box-shadow: inset 3px 0 0 var(--ow-bata);
}
.ow-loan.is-closed {
  background: transparent;
}
.min-w-0 {
  min-width: 0;
}
.ow-loan__head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}
.ow-loan__title {
  margin: 0;
  font-size: 1.2rem;
  line-height: 1.25;
}
.is-late .ow-loan__title {
  color: var(--ow-bata);
}
.is-closed .ow-loan__title {
  font-size: 1.05rem;
  color: var(--ow-ink-soft);
}
.ow-loan__sub {
  margin: 0.15rem 0 0;
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-loan__books {
  list-style: none;
  margin: 1rem 0 0;
  padding: 0;
  display: grid;
  gap: 0.75rem;
}
.ow-loan__book {
  display: grid;
  grid-template-columns: 44px 1fr;
  gap: 0.85rem;
  align-items: start;
}
.is-closed .ow-loan__cover {
  opacity: 0.7;
}
.ow-loan__bookbody {
  display: flex;
  flex-direction: column;
  min-width: 0;
  gap: 0.1rem;
}
.ow-loan__booktitle {
  font-family: var(--ow-font-display);
  font-weight: 600;
  color: var(--ow-ink);
  text-decoration: none;
  line-height: 1.3;
}
.ow-loan__booktitle:hover {
  color: var(--ow-tarum);
  text-decoration: underline;
}
.ow-loan__author,
.ow-loan__itemstate {
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-loan__itemstate {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4rem;
}
.ow-loan__warn {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--ow-bata);
}
.ow-loan__tl {
  margin-top: 1.1rem;
  padding-top: 1rem;
  border-top: 1px dashed var(--ow-line);
}
.ow-loan__fines {
  margin-top: 1rem;
  font-size: 0.9rem;
}
.ow-loan__fineshead {
  margin: 0 0 0.25rem;
  font-weight: 600;
}
.ow-loan__foot {
  margin-top: 1.1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--ow-line);
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}
.ow-loan__countdown {
  margin: 0;
  font-weight: 600;
  color: var(--ow-tarum);
}
.ow-loan__countdown.is-expired {
  color: var(--ow-bata);
}
</style>
