<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterView, RouterLink } from 'vue-router'
import TopBar from '@/components/TopBar.vue'
import BottomNav from '@/components/BottomNav.vue'
import BrandMark from '@/components/BrandMark.vue'
import MainNav from '@/components/MainNav.vue'
import { useAuthStore } from '@/stores/auth'
import { homeFor } from '@/router'
import * as libraryInfo from '@/services/libraryInfoService'
import { publicNav, memberNav, bottomItems } from '@/utils/navigation'

const auth = useAuthStore()
// Anggota yang membuka halaman publik tetap melihat menu anggotanya.
const nav = computed(() => (auth.isMember ? memberNav : publicNav))

const hours = ref('')
const fmt = (t) => String(t).slice(0, 5).replace(':', '.')
onMounted(async () => {
  try {
    const info = await libraryInfo.get()
    hours.value = `${fmt(info.opening_time)}–${fmt(info.closing_time)}`
  } catch {
    hours.value = ''
  }
})
</script>

<template>
  <div class="d-flex flex-column min-vh-100">
    <TopBar contained>
      <MainNav :items="nav">
        <RouterLink v-if="auth.isLoggedIn && !auth.isMember" :to="homeFor(auth.role)">
          Panel
        </RouterLink>
      </MainNav>
    </TopBar>

    <main class="container ow-main flex-grow-1">
      <RouterView />
    </main>

    <footer class="ow-footer d-none d-md-block">
      <div class="container ow-footer__inner">
        <div>
          <BrandMark inverse size="lg" />
          <p class="ow-footer__note">
            Perpustakaan umum. Pesan buku dari rumah, ambil di meja petugas.
          </p>
        </div>
        <div v-if="hours" class="ow-footer__hours">
          <span class="ow-footer__label">Buka setiap hari</span>
          <strong>{{ hours }}</strong>
        </div>
        <nav class="ow-footer__links" aria-label="Tautan bawah">
          <RouterLink to="/catalog">Katalog</RouterLink>
          <RouterLink to="/opening-hours">Jam buka</RouterLink>
          <RouterLink to="/about">Tentang kami</RouterLink>
          <RouterLink v-if="!auth.isLoggedIn" to="/daftar">Daftar anggota</RouterLink>
        </nav>
      </div>
    </footer>

    <BottomNav :items="bottomItems(nav)" />
  </div>
</template>

<style scoped>
.ow-main {
  padding-top: 2rem;
  padding-bottom: 6rem;
}
@media (min-width: 768px) {
  .ow-main {
    padding-top: 3rem;
    padding-bottom: 4.5rem;
  }
}
.ow-footer {
  background: var(--ow-tarum);
  color: #f7f4ec;
  padding: 2.75rem 0;
}
.ow-footer__inner {
  display: grid;
  grid-template-columns: 1.4fr 1fr auto;
  gap: 2rem;
  align-items: start;
}
.ow-footer__note {
  margin: 0.75rem 0 0;
  color: rgba(247, 244, 236, 0.78);
  font-size: 0.9rem;
  max-width: 34ch;
}
.ow-footer__hours {
  display: flex;
  flex-direction: column;
  font-size: 0.9rem;
}
.ow-footer__label {
  color: rgba(247, 244, 236, 0.78);
}
.ow-footer__hours strong {
  font-family: var(--ow-font-display);
  font-size: 1.35rem;
  font-weight: 600;
  font-variant-numeric: lining-nums;
  color: #fff;
}
.ow-footer__links {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  font-size: 0.9rem;
}
.ow-footer__links a {
  color: #f7f4ec;
  text-decoration: none;
}
.ow-footer__links a:hover {
  color: #fff;
  text-decoration: underline;
}
.ow-footer :focus-visible {
  outline-color: #fff;
}
</style>
