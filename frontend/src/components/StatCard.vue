<script setup>
defineProps({
  label: String,
  value: [String, Number],
  icon: { type: String, default: 'bi-bar-chart' },
  tone: { type: String, default: 'var(--ow-primary)' },
})
</script>

<template>
  <div class="ow-card d-flex align-items-center gap-3 h-100">
    <i :class="['bi fs-2', icon]" :style="{ color: tone }"></i>
    <div>
      <div class="text-muted small">{{ label }}</div>
      <div class="fs-4 fw-bold" :style="{ color: tone }">{{ value }}</div>
    </div>
  </div>
</template>
