<script setup>
defineProps({
  active: { type: Number, required: true },
  max: { type: Number, required: true },
})
</script>

<template>
  <span
    class="badge px-3 py-2 fw-medium"
    style="background-color: #e3f1ea; color: #1f5c4a; font-size: 0.875rem"
  >
    <i class="bi bi-bookmark-check me-1"></i>
    Kuota pinjam: {{ active }} dari {{ max }} buku
  </span>
</template>
