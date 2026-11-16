<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()
const appName = import.meta.env.VITE_APP_NAME || 'Omah Wacan'

function goHome() {
  if (auth.isMember) router.push('/member/catalog')
  else if (auth.isStaff) router.push('/panel/dashboard')
  else router.push('/')
}
</script>

<template>
  <div class="min-vh-100 d-flex flex-column">
    <nav class="navbar navbar-expand-md bg-white border-bottom border-ow sticky-top">
      <div class="container">
        <router-link
          class="navbar-brand fw-bold d-flex align-items-center gap-2"
          style="color: var(--ow-primary)"
          to="/"
        >
          <i class="bi bi-book-half"></i>
          <span>{{ appName }}</span>
        </router-link>
        <div class="d-flex align-items-center gap-3">
          <router-link class="nav-link" to="/">Katalog</router-link>
          <router-link class="nav-link" to="/opening-hours">Jam Buka</router-link>
          <router-link class="nav-link" to="/about">Tentang</router-link>
          <router-link v-if="!auth.isLoggedIn" to="/login" class="btn btn-ow-primary px-3"
            >Masuk</router-link
          >
          <button v-else type="button" class="btn btn-ow-primary px-3" @click="goHome">
            Beranda Saya
          </button>
        </div>
      </div>
    </nav>

    <main class="container py-4 flex-grow-1">
      <slot />
    </main>

    <footer class="bg-white border-top border-ow py-3 mt-auto text-center text-ow-muted small">
      <div class="container">
        {{ appName }} — Sistem Informasi Perpustakaan Umum ·
        <router-link to="/about" class="text-decoration-none">Tentang</router-link> ·
        <router-link to="/opening-hours" class="text-decoration-none">Jam Buka</router-link>
      </div>
    </footer>
  </div>
</template>
