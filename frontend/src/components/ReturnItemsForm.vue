<script setup>
import { reactive, watch, computed } from 'vue'
import BookCover from './BookCover.vue'

// items: LoanItemResource[]; hanya buku yang belum dikembalikan yang bisa dipilih.
// Kondisi dipilih dengan tombol besar, karena petugas memilihnya sambil memegang buku.
const props = defineProps({ items: { type: Array, required: true } })
const emit = defineEmits(['update:modelValue'])
defineExpose({ selection: () => selection })

const pending = computed(() => props.items.filter((i) => !i.returned_at))
const selection = reactive({})
const conditions = [
  { value: 'good', label: 'Baik', icon: 'bi-check-circle' },
  { value: 'damaged', label: 'Rusak', icon: 'bi-bandaid' },
  { value: 'lost', label: 'Hilang', icon: 'bi-question-circle' },
]

watch(
  pending,
  (list) => {
    for (const i of list)
      if (!(i.id in selection)) selection[i.id] = { checked: true, condition: 'good' }
  },
  { immediate: true },
)

function payload() {
  return pending.value
    .filter((i) => selection[i.id]?.checked)
    .map((i) => ({ loan_item_id: i.id, condition: selection[i.id].condition }))
}
watch(selection, () => emit('update:modelValue', payload()), { deep: true, immediate: true })
</script>

<template>
  <div>
    <p v-if="!pending.length" class="text-muted mb-0">Semua buku sudah dikembalikan.</p>
    <div
      v-for="i in pending"
      :key="i.id"
      class="ow-ret"
      :class="{ 'is-off': !selection[i.id].checked }"
    >
      <div class="ow-ret__head">
        <input
          :id="`ri-${i.id}`"
          v-model="selection[i.id].checked"
          type="checkbox"
          class="form-check-input ow-ret__check"
        />
        <span class="ow-ret__cover">
          <BookCover
            :title="i.book.title"
            :category-id="i.book.category_id"
            :src="i.book.cover_url"
          />
        </span>
        <label :for="`ri-${i.id}`" class="ow-ret__title">
          {{ i.book.title }}
          <span class="ow-ret__sub">{{
            selection[i.id].checked ? 'Dikembalikan sekarang' : 'Belum dikembalikan'
          }}</span>
        </label>
      </div>
      <fieldset class="ow-ret__conds" :disabled="!selection[i.id].checked">
        <legend class="visually-hidden">Kondisi {{ i.book.title }}</legend>
        <label
          v-for="c in conditions"
          :key="c.value"
          class="ow-ret__cond"
          :class="[`is-${c.value}`, { 'is-on': selection[i.id].condition === c.value }]"
        >
          <input
            v-model="selection[i.id].condition"
            type="radio"
            :name="`cond-${i.id}`"
            :value="c.value"
            class="visually-hidden"
          />
          <i :class="['bi', c.icon]" aria-hidden="true"></i>
          {{ c.label }}
        </label>
      </fieldset>
    </div>
  </div>
</template>

<style scoped>
.ow-ret {
  padding: 0.85rem 0;
  border-bottom: 1px solid var(--ow-line);
}
.ow-ret:first-child {
  padding-top: 0;
}
.ow-ret__head {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.ow-ret__check {
  flex: none;
  width: 1.25rem;
  height: 1.25rem;
  margin: 0;
}
.ow-ret__cover {
  width: 26px;
  flex: none;
}
.ow-ret__title {
  display: flex;
  flex-direction: column;
  font-family: var(--ow-font-display);
  font-weight: 600;
  line-height: 1.3;
  cursor: pointer;
}
.ow-ret__sub {
  font-family: var(--ow-font-ui);
  font-weight: 400;
  font-size: 0.8rem;
  color: var(--ow-ink-soft);
}
.ow-ret.is-off .ow-ret__title {
  color: var(--ow-ink-soft);
}
.ow-ret__conds {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
  margin: 0.75rem 0 0;
  padding: 0;
  border: 0;
}
.ow-ret__cond {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  min-height: 48px;
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  background: var(--ow-surface);
  font-weight: 600;
  color: var(--ow-ink-soft);
  cursor: pointer;
  transition:
    background-color 0.12s ease,
    border-color 0.12s ease;
}
.ow-ret__cond:hover {
  border-color: var(--ow-ink-soft);
}
.ow-ret__cond:has(input:focus-visible) {
  outline: 2px solid var(--ow-tarum);
  outline-offset: 2px;
}
.ow-ret__cond.is-on.is-good {
  background: #e3eee5;
  border-color: var(--ow-daun);
  color: var(--ow-daun);
}
.ow-ret__cond.is-on.is-damaged {
  background: #f4eadf;
  border-color: var(--ow-soga);
  color: var(--ow-soga);
}
.ow-ret__cond.is-on.is-lost {
  background: #f5e3df;
  border-color: var(--ow-bata);
  color: var(--ow-bata);
}
.ow-ret__conds:disabled .ow-ret__cond {
  opacity: 0.45;
  cursor: not-allowed;
}
</style>
