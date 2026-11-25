<script setup>
defineProps({
  message: { type: String, default: 'Belum ada data.' },
  icon: { type: String, default: 'bi-inbox' },
})
</script>

<template>
  <div class="text-center text-muted py-5">
    <i :class="['bi', icon, 'fs-1 d-block mb-2']"></i>
    <div>{{ message }}</div>
    <slot />
  </div>
</template>
