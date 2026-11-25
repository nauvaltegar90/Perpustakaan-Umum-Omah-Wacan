<script setup>
defineProps({ active: Number, max: Number })
</script>

<template>
  <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
    <i class="bi bi-journal-bookmark me-1"></i>Kuota pinjam: {{ active }} / {{ max }}
  </span>
</template>
