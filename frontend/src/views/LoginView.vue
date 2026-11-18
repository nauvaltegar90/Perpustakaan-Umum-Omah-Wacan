<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

const email = ref('')
const password = ref('')
const showPassword = ref(false)
const loading = ref(false)
const errorMessage = ref('')

async function handleSubmit() {
  errorMessage.value = ''
  const trimmedEmail = email.value.trim()

  if (!trimmedEmail) {
    errorMessage.value = 'Email wajib diisi.'
    return
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
    errorMessage.value = 'Format Email tidak valid.'
    return
  }
  if (!password.value) {
    errorMessage.value = 'Kata sandi wajib diisi.'
    return
  }

  loading.value = true
  try {
    const user = await auth.login(trimmedEmail, password.value)
    if (user.role === 'member') {
      router.push('/member/catalog')
    } else {
      router.push('/panel/dashboard')
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Email atau kata sandi salah.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="row justify-content-center py-5">
    <div class="col-12 col-sm-10 col-md-6 col-lg-5">
      <div class="ow-card p-4 shadow-sm">
        <div class="text-center mb-4">
          <h1 class="h4 mb-1" style="color: var(--ow-primary)">
            <i class="bi bi-book-half me-2"></i>Omah Wacan
          </h1>
          <p class="text-ow-muted small mb-0">Masuk ke akun perpustakaan</p>
        </div>

        <div v-if="errorMessage" class="alert alert-danger py-2 small" role="alert">
          {{ errorMessage }}
        </div>

        <form @submit.prevent="handleSubmit" novalidate>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input
              v-model="email"
              type="email"
              class="form-control"
              placeholder="nama@email.com"
              required
            />
          </div>

          <div class="mb-3">
            <label class="form-label">Kata sandi</label>
            <div class="input-group">
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                class="form-control"
                required
              />
              <button
                type="button"
                class="btn btn-outline-secondary"
                @click="showPassword = !showPassword"
              >
                <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-ow-primary w-100 mb-3" :disabled="loading">
            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
            Masuk
          </button>
        </form>

        <p class="text-center text-ow-muted small mb-0">
          Belum punya akun? Daftar langsung di meja petugas Omah Wacan.
        </p>
      </div>
    </div>
  </div>
</template>
