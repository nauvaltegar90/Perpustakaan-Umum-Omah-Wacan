<script setup>
// Tanda Omah Wacan: simbol O-W dari logo (atap rumah di atas buku terbuka) + nama.
// inverse: untuk latar hijau tema (footer, sidebar panel).
import mark from '@/assets/logo-mark.png'
import markLight from '@/assets/logo-mark-light.png'

defineProps({ size: { type: String, default: 'md' }, inverse: Boolean })
</script>

<template>
  <span class="ow-mark" :class="[`ow-mark--${size}`, { 'is-inverse': inverse }]">
    <img :src="inverse ? markLight : mark" alt="" width="202" height="128" />
    <span class="ow-mark__name">Omah Wacan</span>
  </span>
</template>

<style scoped>
.ow-mark {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
}
.ow-mark img {
  height: 1.75em;
  width: auto;
  flex: none;
}
.ow-mark__name {
  font-family: var(--ow-font-display);
  font-weight: 650;
  letter-spacing: -0.015em;
  color: var(--ow-tarum-dark);
}
.ow-mark.is-inverse .ow-mark__name {
  color: #f7f4ec;
}
.ow-mark--md {
  font-size: 1.2rem;
}
.ow-mark--lg {
  font-size: 1.6rem;
}
</style>
