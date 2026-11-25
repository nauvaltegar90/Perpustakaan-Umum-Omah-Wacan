<script setup>
import { reactive, watch, computed } from 'vue'

// items: LoanItemResource[]; hanya buku yang belum dikembalikan yang bisa dipilih.
const props = defineProps({ items: { type: Array, required: true } })
const emit = defineEmits(['update:modelValue'])
defineExpose({ selection: () => selection })

const pending = computed(() => props.items.filter((i) => !i.returned_at))
const selection = reactive({})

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
      class="d-flex flex-wrap align-items-center gap-2 border-bottom py-2"
    >
      <div class="form-check flex-grow-1">
        <input
          :id="`ri-${i.id}`"
          v-model="selection[i.id].checked"
          type="checkbox"
          class="form-check-input"
        />
        <label :for="`ri-${i.id}`" class="form-check-label">{{ i.book.title }}</label>
      </div>
      <select
        v-model="selection[i.id].condition"
        class="form-select w-auto"
        :disabled="!selection[i.id].checked"
        :aria-label="`Kondisi ${i.book.title}`"
      >
        <option value="good">Baik</option>
        <option value="damaged">Rusak</option>
        <option value="lost">Hilang</option>
      </select>
    </div>
  </div>
</template>
