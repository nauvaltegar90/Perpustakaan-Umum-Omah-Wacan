<script setup>
import { computed } from 'vue'
const props = defineProps({ meta: { type: Object, required: true } })
const emit = defineEmits(['change'])
const pages = computed(() => {
  const last = props.meta.last_page
  const cur = props.meta.current_page
  const start = Math.max(1, Math.min(cur - 2, last - 4))
  const end = Math.min(last, start + 4)
  return Array.from({ length: end - start + 1 }, (_, i) => start + i)
})
</script>

<template>
  <nav v-if="meta.last_page > 1" class="d-flex justify-content-center mt-3" aria-label="Halaman">
    <ul class="pagination mb-0 flex-wrap">
      <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
        <button class="page-link" @click="emit('change', meta.current_page - 1)">Sebelumnya</button>
      </li>
      <li
        v-for="p in pages"
        :key="p"
        class="page-item"
        :class="{ active: p === meta.current_page }"
      >
        <button class="page-link" @click="emit('change', p)">{{ p }}</button>
      </li>
      <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
        <button class="page-link" @click="emit('change', meta.current_page + 1)">Berikutnya</button>
      </li>
    </ul>
  </nav>
</template>
