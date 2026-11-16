<script setup>
defineProps({
  message: { type: String, default: 'Belum ada data.' },
})
</script>

<template>
  <div class="ow-card text-center py-5 px-3 text-ow-muted">
    <p class="mb-2">{{ message }}</p>
    <slot />
  </div>
</template>
