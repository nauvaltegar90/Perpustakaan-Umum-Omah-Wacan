<script setup>
// Tanda Omah Wacan: atap rumah (omah) di atas buku terbuka (wacan).
defineProps({ size: { type: String, default: 'md' } })
</script>

<template>
  <span class="ow-mark" :class="`ow-mark--${size}`">
    <svg viewBox="0 0 28 28" aria-hidden="true" focusable="false">
      <path d="M3 12.5 14 4l11 8.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
      <path
        d="M6.5 14.5v8.2c2.9-1.1 5.3-1.1 7.5.4 2.2-1.5 4.6-1.5 7.5-.4v-8.2c-2.9-1.1-5.3-1.1-7.5.4-2.2-1.5-4.6-1.5-7.5-.4Z"
        fill="var(--ow-soga)"
      />
      <path d="M14 15v8" stroke="var(--ow-paper)" stroke-width="1.2" />
    </svg>
    <span class="ow-mark__name">Omah Wacan</span>
  </span>
</template>

<style scoped>
.ow-mark {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--ow-tarum);
}
.ow-mark svg {
  width: 1.6em;
  height: 1.6em;
  flex: none;
}
.ow-mark__name {
  font-family: var(--ow-font-display);
  font-weight: 650;
  letter-spacing: -0.015em;
  color: var(--ow-ink);
}
.ow-mark--md {
  font-size: 1.2rem;
}
.ow-mark--lg {
  font-size: 1.6rem;
}
</style>
