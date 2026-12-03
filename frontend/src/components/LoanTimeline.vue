<script setup>
import { computed } from 'vue'
import {
  formatDateShort as formatDate,
  formatDateTimeShort as formatDateTime,
} from '@/utils/formatDate'

/*
 * Perjalanan satu transaksi: Dipesan -> Diambil -> Dikembalikan.
 * Titik penuh = sudah terjadi, cincin = langkah berikutnya, garis putus = belum.
 * Pesanan yang dibatalkan atau tidak diambil berhenti di langkah kedua.
 * Data dari LoanResource: reserved_at, pickup_deadline, borrowed_at,
 * handed_over_by, due_date, completed_at, status, is_late.
 */
const props = defineProps({
  loan: { type: Object, required: true },
})

const steps = computed(() => {
  const l = props.loan
  const out = [{ key: 'reserved', label: 'Dipesan', when: formatDateTime(l.reserved_at), state: 'done' }]

  if (l.status === 'cancelled') {
    out.push({ key: 'end', label: 'Dibatalkan', when: 'Stok buku dikembalikan', state: 'stopped' })
    return out
  }
  if (l.status === 'expired') {
    out.push({
      key: 'end',
      label: 'Kadaluarsa',
      when: `Tidak diambil sampai ${formatDateTime(l.pickup_deadline)}`,
      state: 'stopped',
    })
    return out
  }

  if (l.borrowed_at) {
    out.push({
      key: 'borrowed',
      label: 'Diambil',
      when: formatDate(l.borrowed_at),
      by: l.handed_over_by?.name
        ? `Diserahkan ${l.handed_over_by.name}${l.pickup_method === 'account' ? ', tanpa kode (dicek lewat akun)' : ''}`
        : '',
      state: 'done',
    })
  } else {
    out.push({
      key: 'borrowed',
      label: 'Diambil',
      when: `Sebelum ${formatDateTime(l.pickup_deadline)}`,
      state: 'next',
    })
  }

  if (l.completed_at) {
    out.push({ key: 'returned', label: 'Dikembalikan', when: formatDate(l.completed_at), state: 'done' })
  } else if (l.status === 'borrowed') {
    out.push({
      key: 'returned',
      label: l.is_late ? 'Terlambat dikembalikan' : 'Dikembalikan',
      when: `Batas ${formatDate(l.due_date)}`,
      state: l.is_late ? 'late' : 'next',
    })
  } else {
    out.push({ key: 'returned', label: 'Dikembalikan', when: '', state: 'todo' })
  }
  return out
})

const stateText = {
  done: 'sudah',
  next: 'berikutnya',
  todo: 'belum',
  late: 'terlambat',
  stopped: 'berhenti',
}
</script>

<template>
  <div class="ow-tl-wrap">
  <ol class="ow-tl">
    <li v-for="s in steps" :key="s.key" class="ow-tl__step" :class="`st-${s.state}`">
      <span class="ow-tl__dot" aria-hidden="true">
        <i v-if="s.state === 'done'" class="bi bi-check-lg"></i>
        <i v-else-if="s.state === 'stopped'" class="bi bi-x-lg"></i>
        <i v-else-if="s.state === 'late'" class="bi bi-exclamation-lg"></i>
      </span>
      <span class="ow-tl__body">
        <span class="ow-tl__label">
          {{ s.label }}<span class="visually-hidden"> ({{ stateText[s.state] }})</span>
        </span>
        <span v-if="s.when" class="ow-tl__when">{{ s.when }}</span>
        <span v-if="s.by" class="ow-tl__when">{{ s.by }}</span>
      </span>
    </li>
  </ol>
  </div>
</template>

<style scoped>
.ow-tl-wrap {
  container-type: inline-size;
}
.ow-tl {
  --dot: 1.5rem;
  display: flex;
  margin: 0;
  padding: 0;
  list-style: none;
}
.ow-tl__step {
  position: relative;
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  padding-right: 0.75rem;
}
/* Garis penghubung ke langkah berikutnya. */
.ow-tl__step:not(:last-child)::after {
  content: '';
  position: absolute;
  top: calc(var(--dot) / 2 - 1px);
  left: calc(var(--dot) + 0.35rem);
  right: 0.35rem;
  height: 2px;
  background: var(--ow-tarum);
}
.ow-tl__step.st-next::after,
.ow-tl__step.st-todo::after,
.ow-tl__step.st-late::after {
  background: repeating-linear-gradient(90deg, var(--ow-line) 0 6px, transparent 6px 10px);
}
.ow-tl__step:has(+ .st-next)::after,
.ow-tl__step:has(+ .st-todo)::after,
.ow-tl__step:has(+ .st-late)::after,
.ow-tl__step:has(+ .st-stopped)::after {
  background: repeating-linear-gradient(90deg, var(--ow-ink-soft) 0 6px, transparent 6px 10px);
  opacity: 0.45;
}
.ow-tl__dot {
  width: var(--dot);
  height: var(--dot);
  flex: none;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.85rem;
  color: #fff;
  border: 2px solid var(--ow-line);
  background: var(--ow-surface);
}
.st-done .ow-tl__dot {
  background: var(--ow-tarum);
  border-color: var(--ow-tarum);
}
.st-next .ow-tl__dot {
  border-color: var(--ow-tarum);
  box-shadow: inset 0 0 0 3px var(--ow-surface), inset 0 0 0 10px var(--ow-tarum-tint);
}
.st-late .ow-tl__dot {
  background: var(--ow-bata);
  border-color: var(--ow-bata);
}
.st-stopped .ow-tl__dot {
  background: var(--ow-ink-soft);
  border-color: var(--ow-ink-soft);
}
.ow-tl__body {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.ow-tl__label {
  font-weight: 600;
  font-size: 0.925rem;
  color: var(--ow-ink);
}
.st-todo .ow-tl__label {
  color: var(--ow-ink-soft);
  font-weight: 500;
}
.st-late .ow-tl__label {
  color: var(--ow-bata);
}
.ow-tl__when {
  font-size: 0.825rem;
  color: var(--ow-ink-soft);
}
.st-next .ow-tl__when {
  color: var(--ow-tarum);
  font-weight: 600;
}
.st-late .ow-tl__when {
  color: var(--ow-bata);
  font-weight: 600;
}

/* Sempit: susun tegak, garis turun di bawah titik. */
@container (max-width: 420px) {
  .ow-tl {
    flex-direction: column;
  }
  .ow-tl__step {
    flex-direction: row;
    gap: 0.75rem;
    padding: 0 0 1rem;
  }
  .ow-tl__step:last-child {
    padding-bottom: 0;
  }
  .ow-tl__step:not(:last-child)::after {
    top: calc(var(--dot) + 0.3rem);
    bottom: 0.3rem;
    left: calc(var(--dot) / 2 - 1px);
    right: auto;
    width: 2px;
    height: auto;
  }
  .ow-tl__step.st-next::after,
  .ow-tl__step.st-todo::after,
  .ow-tl__step.st-late::after,
  .ow-tl__step:has(+ .st-next)::after,
  .ow-tl__step:has(+ .st-todo)::after,
  .ow-tl__step:has(+ .st-late)::after,
  .ow-tl__step:has(+ .st-stopped)::after {
    background: repeating-linear-gradient(180deg, var(--ow-ink-soft) 0 6px, transparent 6px 10px);
  }
}
</style>
