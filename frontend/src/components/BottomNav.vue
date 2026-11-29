<script setup>
import { RouterLink } from 'vue-router'
defineProps({ items: { type: Array, required: true } })
</script>

<template>
  <nav class="ow-bottom-nav d-md-none" aria-label="Navigasi bawah">
    <!-- Tautan beranda ('/' atau exact) hanya aktif di alamatnya sendiri, bukan di semua turunannya. -->
    <RouterLink
      v-for="i in items"
      :key="i.to"
      :to="i.to"
      class="ow-bn-link"
      :active-class="i.exact || i.to === '/' ? '' : 'active'"
      :exact-active-class="i.exact || i.to === '/' ? 'active' : ''"
    >
      <i :class="['bi fs-5', i.icon]"></i>
      <span>{{ i.label }}</span>
    </RouterLink>
  </nav>
</template>

<style scoped>
.ow-bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  display: flex;
  background: var(--ow-surface);
  border-top: 1px solid var(--ow-border);
  z-index: 1030;
}
.ow-bn-link {
  flex: 1;
  min-height: 56px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-size: 0.72rem;
  color: var(--ow-text-muted);
  text-decoration: none;
}
.ow-bn-link.active {
  color: var(--ow-primary);
  font-weight: 600;
}
</style>
