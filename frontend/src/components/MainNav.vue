<script setup>
import { RouterLink } from 'vue-router'

// Navbar atas (desktop & tablet). Gaya .ow-mainnav ada di main.css.
defineProps({
  items: { type: Array, required: true },
  label: { type: String, default: 'Navigasi utama' },
})
</script>

<template>
  <nav class="ow-mainnav d-none d-md-flex" :aria-label="label">
    <RouterLink
      v-for="n in items"
      :key="n.to"
      :to="n.to"
      :active-class="n.exact ? '' : 'is-active'"
      :exact-active-class="n.exact ? 'is-active' : ''"
      >{{ n.label }}</RouterLink
    >
    <slot />
  </nav>
</template>
