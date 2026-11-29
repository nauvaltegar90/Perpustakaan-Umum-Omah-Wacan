<script setup>
import { onMounted, onUnmounted, watch } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import TopBar from '@/components/TopBar.vue'
import SidebarMenu from '@/components/SidebarMenu.vue'
import BottomNav from '@/components/BottomNav.vue'
import { useUiStore } from '@/stores/ui'
import { useBreakpoint } from '@/composables/useBreakpoint'

const ui = useUiStore()
const { isDesktop } = useBreakpoint()
const route = useRoute()
const nav = [
  { to: '/panel/dashboard', icon: 'bi-house', label: 'Beranda' },
  { to: '/panel/loans', icon: 'bi-arrow-left-right', label: 'Pinjam' },
  { to: '/panel/books', icon: 'bi-book', label: 'Buku' },
  { to: '/panel/fines', icon: 'bi-cash-coin', label: 'Denda' },
]

onMounted(() => ui.loadCounts(true))
watch(
  () => route.path,
  () => ui.loadCounts(),
)

function onKey(e) {
  if (e.key === 'Escape' && ui.sidebarOpen) ui.sidebarOpen = false
}
onMounted(() => window.addEventListener('keydown', onKey))
onUnmounted(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <div class="ow-panel">
    <!-- Ponsel & tablet: bilah atas dengan tombol menu. Desktop: cukup sidebar. -->
    <TopBar v-if="!isDesktop" menu-button />

    <div
      v-if="ui.sidebarOpen && !isDesktop"
      class="ow-panel__scrim"
      @click="ui.sidebarOpen = false"
    ></div>
    <!-- Laci yang tertutup tidak boleh bisa difokus lewat Tab. -->
    <aside
      class="ow-panel__side"
      :class="{ open: ui.sidebarOpen }"
      :inert="!isDesktop && !ui.sidebarOpen"
    >
      <SidebarMenu />
    </aside>

    <main class="ow-panel__main">
      <RouterView />
    </main>

    <BottomNav :items="nav" />
  </div>
</template>

<style scoped>
.ow-panel {
  min-height: 100vh;
}
.ow-panel__side {
  position: fixed;
  inset: 0 auto 0 0;
  width: 256px;
  background: var(--ow-tarum);
  z-index: 1040;
}
.ow-panel__main {
  min-width: 0;
  padding: 1.5rem 1rem 6rem;
}
@media (min-width: 768px) {
  .ow-panel__main {
    padding: 2rem 2rem 4rem;
  }
}
@media (min-width: 1024px) {
  .ow-panel__main {
    margin-left: 256px;
    padding: 2.25rem 2.75rem 4rem;
    max-width: calc(1240px + 256px);
  }
}
@media (max-width: 1023.98px) {
  .ow-panel__side {
    transform: translateX(-100%);
    transition: transform 0.2s ease;
  }
  /* Bayangan hanya saat laci terbuka; kalau tidak, bayangannya bocor di tepi layar. */
  .ow-panel__side.open {
    transform: translateX(0);
    box-shadow: 0 0 40px rgba(0, 0, 0, 0.25);
  }
}
.ow-panel__scrim {
  position: fixed;
  inset: 0;
  background: rgba(20, 26, 44, 0.45);
  z-index: 1039;
}
</style>
