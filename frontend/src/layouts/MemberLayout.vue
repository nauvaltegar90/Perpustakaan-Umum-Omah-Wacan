<script setup>
import { ref, watch, onMounted } from 'vue'
import { RouterView, RouterLink, useRoute } from 'vue-router'
import TopBar from '@/components/TopBar.vue'
import BottomNav from '@/components/BottomNav.vue'
import * as fineService from '@/services/fineService'

const route = useRoute()
const totalUnpaid = ref(0)
const nav = [
  { to: '/member/catalog', icon: 'bi-book', label: 'Katalog' },
  { to: '/member/loans', icon: 'bi-journal-check', label: 'Pesanan' },
  { to: '/member/fines', icon: 'bi-cash-coin', label: 'Denda' },
  { to: '/member/profile', icon: 'bi-person', label: 'Profil' },
]

async function loadFines() {
  try {
    totalUnpaid.value = (await fineService.myFines()).total_unpaid ?? 0
  } catch {
    // spanduk bersifat tambahan; galat ditangani interceptor
  }
}
onMounted(loadFines)
watch(() => route.path, loadFines)
</script>

<template>
  <div class="d-flex flex-column min-vh-100">
    <TopBar>
      <nav class="d-none d-md-flex gap-3 ms-4">
        <RouterLink v-for="n in nav" :key="n.to" :to="n.to" active-class="fw-bold">{{
          n.label
        }}</RouterLink>
      </nav>
    </TopBar>
    <div
      v-if="totalUnpaid > 0"
      class="py-2 px-3 text-center"
      style="background: #fff3cd; color: #664d03"
      role="alert"
    >
      <i class="bi bi-exclamation-triangle me-1"></i>
      Lunasi denda di meja petugas untuk bisa memesan lagi.
    </div>
    <main class="container py-4 flex-grow-1" style="padding-bottom: 5rem !important">
      <RouterView />
    </main>
    <BottomNav :items="nav" />
  </div>
</template>
