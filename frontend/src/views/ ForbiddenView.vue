<script setup>
import { useAuthStore } from '@/stores/auth'
const auth = useAuthStore()
</script>

<template>
  <div class="text-center py-5">
    <h1 class="h3 mb-3">Akses Ditolak</h1>
    <p class="text-ow-muted mb-4">Kamu tidak punya akses ke halaman ini.</p>
    <router-link
      :to="auth.isMember ? '/member/catalog' : auth.isStaff ? '/panel/dashboard' : '/'"
      class="btn btn-ow-primary px-4"
    >
      Kembali ke Beranda
    </router-link>
  </div>
</template>
