<script setup>
import { ref, onMounted } from 'vue'
import { RouterView, RouterLink } from 'vue-router'
import TopBar from '@/components/TopBar.vue'
import BottomNav from '@/components/BottomNav.vue'
import BrandMark from '@/components/BrandMark.vue'
import { useAuthStore } from '@/stores/auth'
import { homeFor } from '@/router'
import * as libraryInfo from '@/services/libraryInfoService'

const auth = useAuthStore()
const nav = [
  { to: '/', icon: 'bi-book', label: 'Katalog' },
  { to: '/opening-hours', icon: 'bi-clock', label: 'Jam Buka' },
  { to: '/about', icon: 'bi-info-circle', label: 'Tentang' },
]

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
      <nav class="ow-mainnav d-none d-md-flex" aria-label="Navigasi utama">
        <RouterLink to="/" exact-active-class="is-active">Katalog</RouterLink>
        <RouterLink to="/opening-hours" active-class="is-active">Jam Buka</RouterLink>
        <RouterLink to="/about" active-class="is-active">Tentang</RouterLink>
        <RouterLink v-if="auth.isLoggedIn && auth.role" :to="homeFor(auth.role)">
          {{ auth.isMember ? 'Area anggota' : 'Panel' }}
        </RouterLink>
      </nav>
    </TopBar>

    <main class="container ow-main flex-grow-1">
      <RouterView />
    </main>

    <footer class="ow-footer d-none d-md-block">
      <div class="container ow-footer__inner">
        <div>
          <BrandMark />
          <p class="ow-footer__note">
            Perpustakaan umum. Pesan buku dari rumah, ambil di meja petugas.
          </p>
        </div>
        <div v-if="hours" class="ow-footer__hours">
          <span class="text-muted">Buka setiap hari</span>
          <strong>{{ hours }}</strong>
        </div>
        <nav class="ow-footer__links" aria-label="Tautan bawah">
          <RouterLink to="/opening-hours">Jam buka</RouterLink>
          <RouterLink to="/about">Tentang kami</RouterLink>
          <RouterLink v-if="!auth.isLoggedIn" to="/login">Masuk anggota</RouterLink>
        </nav>
      </div>
    </footer>

    <BottomNav :items="nav" />
  </div>
</template>

<style scoped>
.ow-mainnav {
  gap: 1.75rem;
  margin-left: 2.25rem;
  align-self: stretch;
}
.ow-mainnav a {
  display: inline-flex;
  align-items: center;
  color: var(--ow-ink-soft);
  text-decoration: none;
  font-weight: 500;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
}
.ow-mainnav a:hover {
  color: var(--ow-ink);
}
.ow-mainnav a.is-active {
  color: var(--ow-tarum);
  border-bottom-color: var(--ow-tarum);
  font-weight: 600;
}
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
  background: var(--ow-surface);
  border-top: 1px solid var(--ow-line);
  padding: 2rem 0;
}
.ow-footer__inner {
  display: grid;
  grid-template-columns: 1.4fr 1fr auto;
  gap: 2rem;
  align-items: start;
}
.ow-footer__note {
  margin: 0.5rem 0 0;
  color: var(--ow-ink-soft);
  font-size: 0.9rem;
  max-width: 34ch;
}
.ow-footer__hours {
  display: flex;
  flex-direction: column;
  font-size: 0.9rem;
}
.ow-footer__hours strong {
  font-family: var(--ow-font-display);
  font-size: 1.35rem;
  font-weight: 600;
  font-variant-numeric: lining-nums;
}
.ow-footer__links {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  font-size: 0.9rem;
}
</style>
