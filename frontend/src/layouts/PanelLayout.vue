<script setup>
import { RouterView } from 'vue-router'
import TopBar from '@/components/TopBar.vue'
import SidebarMenu from '@/components/SidebarMenu.vue'
import BottomNav from '@/components/BottomNav.vue'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
const nav = [
  { to: '/panel/dashboard', icon: 'bi-speedometer2', label: 'Dasbor' },
  { to: '/panel/books', icon: 'bi-book', label: 'Buku' },
  { to: '/panel/loans', icon: 'bi-arrow-left-right', label: 'Pinjam' },
  { to: '/panel/fines', icon: 'bi-cash-coin', label: 'Denda' },
]
</script>

<template>
  <div class="d-flex flex-column min-vh-100">
    <TopBar menu-button />
    <div class="d-flex flex-grow-1 position-relative">
      <div
        v-if="ui.sidebarOpen"
        class="d-lg-none position-fixed top-0 start-0 w-100 h-100"
        style="background: rgba(0, 0, 0, 0.4); z-index: 1039"
        @click="ui.sidebarOpen = false"
      ></div>
      <aside class="ow-sidebar" :class="{ open: ui.sidebarOpen }">
        <SidebarMenu />
      </aside>
      <main class="flex-grow-1 p-3 p-md-4" style="min-width: 0; padding-bottom: 5rem !important">
        <RouterView />
      </main>
    </div>
    <BottomNav :items="nav" />
  </div>
</template>

<style scoped>
.ow-sidebar {
  width: 240px;
  flex-shrink: 0;
  background: var(--ow-primary);
  min-height: calc(100vh - 60px);
}
@media (max-width: 1023.98px) {
  .ow-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    z-index: 1040;
    padding-top: 1rem;
    transform: translateX(-100%);
    transition: transform 0.2s;
  }
  .ow-sidebar.open {
    transform: translateX(0);
  }
}
</style>
