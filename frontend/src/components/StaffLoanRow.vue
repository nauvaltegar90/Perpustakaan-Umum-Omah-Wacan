<script setup>
import { computed } from 'vue'
import BookCover from './BookCover.vue'
import StatusBadge from './StatusBadge.vue'
import { loanStatusKey, formatMemberNumber } from '@/utils/labels'
import { formatDateShort, formatDateTimeShort } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { pickupCountdown } from '@/utils/pickupCountdown'
import { dueText } from '@/utils/daysUntil'

/*
 * Satu transaksi di panel petugas: siapa, buku apa, tenggat apa, lalu tombol
 * aksinya di kanan (slot "actions"). Tenggat ditulis relatif supaya petugas
 * langsung tahu mana yang mendesak.
 */
const props = defineProps({
  loan: { type: Object, required: true },
  now: { type: Number, default: () => Date.now() },
})

const key = computed(() => loanStatusKey(props.loan))
const deadline = computed(() => {
  const l = props.loan
  if (l.status === 'reserved') {
    const c = pickupCountdown(l.pickup_deadline, props.now)
    return {
      label: `Ambil sebelum ${formatDateTimeShort(l.pickup_deadline)}`,
      hint: c.expired ? 'Batas ambil lewat' : c.text.replace('Sisa', 'sisa'),
      urgent: c.expired || new Date(l.pickup_deadline).getTime() - props.now < 6 * 3600000,
    }
  }
  if (l.status === 'borrowed')
    return {
      label: `Batas kembali ${formatDateShort(l.due_date)}`,
      hint: dueText(l.due_date),
      urgent: l.is_late,
    }
  if (l.completed_at) return { label: `Selesai ${formatDateShort(l.completed_at)}`, hint: '', urgent: false }
  return { label: `Dipesan ${formatDateShort(l.reserved_at)}`, hint: '', urgent: false }
})
</script>

<template>
  <article class="ow-srow" :class="{ 'is-late': key === 'late' }">
    <div class="ow-srow__who">
      <span class="ow-srow__name">{{ loan.member?.name }}</span>
      <span class="ow-srow__num">{{ formatMemberNumber(loan.member?.member_number) }}</span>
      <span
        v-if="loan.status === 'reserved' && loan.member?.identity_verified === false"
        class="ow-srow__idcheck"
        ><i class="bi bi-person-vcard" aria-hidden="true"></i> Cek kartu identitas</span
      >
    </div>

    <ul class="ow-srow__books">
      <li v-for="it in loan.items" :key="it.id">
        <span class="ow-srow__cover">
          <BookCover
            :title="it.book.title"
            :author="it.book.author"
            :category-id="it.book.category_id"
            :src="it.book.cover_url"
          />
        </span>
        <span class="ow-srow__title">{{ it.book.title }}</span>
      </li>
    </ul>

    <div class="ow-srow__when" :class="{ 'is-urgent': deadline.urgent }">
      <span>{{ deadline.label }}</span>
      <span v-if="deadline.hint" class="ow-srow__hint">{{ deadline.hint }}</span>
      <span v-if="loan.total_unpaid_fine > 0" class="ow-srow__fine"
        >Denda {{ formatRupiah(loan.total_unpaid_fine) }}</span
      >
    </div>

    <div class="ow-srow__status"><StatusBadge type="loan" :value="key" /></div>

    <div class="ow-srow__actions"><slot name="actions" /></div>
  </article>
</template>

<style scoped>
.ow-srow {
  display: grid;
  grid-template-columns: minmax(140px, 1.1fr) minmax(180px, 1.6fr) minmax(170px, 1.2fr) auto auto;
  gap: 0.5rem 1.25rem;
  align-items: center;
  padding: 0.9rem 1rem;
  background: var(--ow-surface);
  border-bottom: 1px solid var(--ow-line);
}
.ow-srow.is-late {
  box-shadow: inset 3px 0 0 var(--ow-bata);
}
.ow-srow__who {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.ow-srow__name {
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ow-srow__num {
  font-size: 0.825rem;
  color: var(--ow-ink-soft);
  font-variant-numeric: tabular-nums;
}
.ow-srow__idcheck {
  margin-top: 0.2rem;
  font-size: 0.8rem;
  font-weight: 700;
  color: var(--ow-soga);
}
.ow-srow__books {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  min-width: 0;
}
.ow-srow__books li {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  min-width: 0;
}
.ow-srow__cover {
  width: 22px;
  flex: none;
}
.ow-srow__title {
  font-size: 0.925rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ow-srow__when {
  display: flex;
  flex-direction: column;
  font-size: 0.875rem;
}
.ow-srow__hint {
  color: var(--ow-ink-soft);
}
.ow-srow__when.is-urgent .ow-srow__hint {
  color: var(--ow-bata);
  font-weight: 600;
}
.ow-srow__fine {
  color: var(--ow-soga);
  font-weight: 600;
}
.ow-srow__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 0.4rem;
}

@media (max-width: 1199.98px) {
  .ow-srow {
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.3fr) minmax(0, 1fr) auto;
  }
  .ow-srow__actions {
    grid-column: 1 / -1;
    justify-content: flex-start;
  }
}
@media (max-width: 767.98px) {
  .ow-srow {
    grid-template-columns: 1fr auto;
    gap: 0.6rem 1rem;
  }
  .ow-srow__who {
    grid-column: 1;
    grid-row: 1;
  }
  .ow-srow__status {
    grid-column: 2;
    grid-row: 1;
  }
  .ow-srow__books,
  .ow-srow__when {
    grid-column: 1 / -1;
  }
}
</style>
