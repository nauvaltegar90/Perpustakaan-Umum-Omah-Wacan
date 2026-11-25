<script setup>
import { useAuthStore } from '@/stores/auth'
import { homeFor } from '@/router'
const auth = useAuthStore()
</script>

<template>
  <div class="container text-center py-5">
    <i class="bi bi-shield-lock fs-1 text-muted"></i>
    <h1 class="ow-page-title mt-2">Akses ditolak</h1>
    <p class="text-muted">Anda tidak punya izin untuk membuka halaman ini.</p>
    <router-link :to="auth.role ? homeFor(auth.role) : '/'" class="btn btn-primary"
      >Kembali</router-link
    >
  </div>
</template>
