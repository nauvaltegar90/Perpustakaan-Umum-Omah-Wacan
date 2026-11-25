<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import * as authService from '@/services/authService'
import StatusBadge from '@/components/StatusBadge.vue'
import { errorText, fieldErrors } from '@/utils/labels'
import { passwordOk, hasErrors } from '@/utils/validate'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const pw = reactive({ current_password: '', new_password: '', new_password_confirmation: '' })
const errs = ref({})
const busy = ref(false)

async function save() {
  const e = {}
  if (!pw.current_password) e.current_password = 'Kata sandi lama wajib diisi.'
  if (!passwordOk(pw.new_password))
    e.new_password = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
  else if (pw.new_password === pw.current_password)
    e.new_password = 'Kata sandi baru harus berbeda dari yang lama.'
  if (pw.new_password !== pw.new_password_confirmation)
    e.new_password_confirmation = 'Konfirmasi kata sandi tidak sama.'
  errs.value = e
  if (hasErrors(e)) return
  busy.value = true
  try {
    await authService.changePassword({ ...pw })
    ui.pushToast('success', 'Kata sandi berhasil diperbarui.')
    Object.assign(pw, { current_password: '', new_password: '', new_password_confirmation: '' })
  } catch (err) {
    errs.value = fieldErrors(err)
    if (!err.handled && !hasErrors(errs.value)) ui.pushToast('error', errorText(err))
  } finally {
    busy.value = false
  }
}

async function logout() {
  await auth.logout()
  ui.pushToast('success', 'Anda sudah keluar.')
  router.push({ name: 'login' })
}
</script>

<template>
  <div v-if="auth.user" style="max-width: 640px">
    <h1 class="ow-page-title mb-3">Akun</h1>
    <div class="ow-card mb-3">
      <dl class="row mb-0">
        <dt class="col-4">Nama</dt>
        <dd class="col-8">{{ auth.user.name }}</dd>
        <dt class="col-4">Email</dt>
        <dd class="col-8">{{ auth.user.email }}</dd>
        <dt class="col-4">Peran</dt>
        <dd class="col-8"><StatusBadge type="role" :value="auth.user.role" /></dd>
      </dl>
    </div>
    <form class="ow-card mb-3" novalidate @submit.prevent="save">
      <h2 class="h6">Ganti kata sandi</h2>
      <div class="mb-3">
        <label for="cp" class="form-label">Kata sandi lama</label>
        <input
          id="cp"
          v-model="pw.current_password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errs.current_password }"
          autocomplete="current-password"
        />
        <div class="invalid-feedback">{{ errs.current_password }}</div>
      </div>
      <div class="mb-3">
        <label for="np" class="form-label">Kata sandi baru</label>
        <input
          id="np"
          v-model="pw.new_password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errs.new_password }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ errs.new_password }}</div>
      </div>
      <div class="mb-3">
        <label for="npc" class="form-label">Ulangi kata sandi baru</label>
        <input
          id="npc"
          v-model="pw.new_password_confirmation"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errs.new_password_confirmation }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ errs.new_password_confirmation }}</div>
      </div>
      <button class="btn btn-primary" :disabled="busy">
        <span v-if="busy" class="spinner-border spinner-border-sm"></span>Simpan
      </button>
    </form>
    <button class="btn btn-outline-danger w-100" @click="logout">Keluar</button>
  </div>
</template>
