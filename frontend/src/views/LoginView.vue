<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { homeFor } from '@/router'
import { errorText } from '@/utils/labels'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const show = ref(false)
const busy = ref(false)
const error = ref('')
const errs = ref({})

function validate() {
  const e = {}
  if (!email.value.trim()) e.email = 'Email wajib diisi.'
  else if (!/^\S+@\S+\.\S+$/.test(email.value.trim())) e.email = 'Format email tidak benar.'
  if (!password.value) e.password = 'Kata sandi wajib diisi.'
  errs.value = e
  return !Object.keys(e).length
}

async function submit() {
  error.value = ''
  if (!validate()) return
  busy.value = true
  try {
    const user = await auth.login(email.value.trim(), password.value)
    const redirect = route.query.redirect
    router.push(
      typeof redirect === 'string' && redirect.startsWith('/') ? redirect : homeFor(user.role),
    )
  } catch (e) {
    if (e.response?.status === 422) error.value = 'Email atau kata sandi salah.'
    else if (!e.handled) error.value = errorText(e)
    else if (e.response?.status === 403) error.value = e.response.data?.message || errorText(e)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <form class="ow-card w-100" style="max-width: 420px" novalidate @submit.prevent="submit">
      <div class="text-center mb-3">
        <router-link to="/" class="ow-brand fs-3"
          ><i class="bi bi-book-half me-1"></i>Omah Wacan</router-link
        >
        <div class="text-muted">Masuk ke akun Anda</div>
      </div>
      <div v-if="error" class="alert alert-danger" role="alert">{{ error }}</div>
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input
          id="email"
          v-model="email"
          type="email"
          class="form-control"
          :class="{ 'is-invalid': errs.email }"
          autocomplete="username"
        />
        <div class="invalid-feedback">{{ errs.email }}</div>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Kata sandi</label>
        <div class="input-group has-validation">
          <input
            id="password"
            v-model="password"
            :type="show ? 'text' : 'password'"
            class="form-control"
            :class="{ 'is-invalid': errs.password }"
            autocomplete="current-password"
          />
          <button
            type="button"
            class="btn btn-outline-secondary"
            :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
            @click="show = !show"
          >
            <i :class="['bi', show ? 'bi-eye-slash' : 'bi-eye']"></i>
          </button>
          <div class="invalid-feedback">{{ errs.password }}</div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-100" :disabled="busy">
        <span v-if="busy" class="spinner-border spinner-border-sm"></span>Masuk
      </button>
      <p class="small text-muted text-center mt-3 mb-0">
        Belum punya akun? <router-link to="/daftar">Daftar sebagai anggota</router-link>
      </p>
    </form>
  </div>
</template>
