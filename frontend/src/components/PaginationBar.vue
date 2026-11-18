<script setup>
defineProps({
  meta: { type: Object, required: true },
})
defineEmits(['change'])
</script>

<template>
  <nav
    v-if="meta && meta.last_page > 1"
    aria-label="Navigasi halaman"
    class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2"
  >
    <span class="text-ow-muted small">
      Halaman {{ meta.current_page }} dari {{ meta.last_page }} (Total {{ meta.total }} data)
    </span>
    <ul class="pagination pagination-sm mb-0">
      <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
        <button type="button" class="page-link" @click="$emit('change', meta.current_page - 1)">
          Sebelumnya
        </button>
      </li>
      <li
        v-for="p in meta.last_page"
        :key="p"
        class="page-item"
        :class="{ active: p === meta.current_page }"
      >
        <button
          type="button"
          class="page-link"
          :style="
            p === meta.current_page
              ? { backgroundColor: 'var(--ow-primary)', borderColor: 'var(--ow-primary)' }
              : {}
          "
          @click="$emit('change', p)"
        >
          {{ p }}
        </button>
      </li>
      <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
        <button type="button" class="page-link" @click="$emit('change', meta.current_page + 1)">
          Berikutnya
        </button>
      </li>
    </ul>
  </nav>
</template>
