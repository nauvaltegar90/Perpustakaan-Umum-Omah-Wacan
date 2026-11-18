<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import authService from '@/services/authService'
import { ROLE_LABELS } from '@/utils/labels'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const currentPassword = ref('')
const newPassword = ref('')
const newPasswordConfirmation = ref('')
const saving = ref(false)
const errorMsg = ref('')

async function handleChangePassword() {
  errorMsg.value = ''
  if (!currentPassword.value || !newPassword.value) {
    errorMsg.value = 'Kata sandi lama dan baru wajib diisi.'
    return
  }
  if (
    newPassword.value.length < 8 ||
    !/[A-Za-z]/.test(newPassword.value) ||
    !/\d/.test(newPassword.value)
  ) {
    errorMsg.value = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
    return
  }
  if (newPassword.value !== newPasswordConfirmation.value) {
    errorMsg.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }

  saving.value = true
  try {
    await authService.changePassword({
      current_password: currentPassword.value,
      new_password: newPassword.value,
      new_password_confirmation: newPasswordConfirmation.value,
    })
    currentPassword.value = ''
    newPassword.value = ''
    newPasswordConfirmation.value = ''
    ui.pushToast('success', 'Perubahan disimpan.')
  } catch (err) {
    errorMsg.value = err.response?.data?.message || 'Gagal mengganti kata sandi.'
  } finally {
    saving.value = false
  }
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-7">
      <div class="ow-card p-4 mb-4">
        <h1 class="h4 mb-3" style="color: var(--ow-primary)">Akun Staf</h1>
        <div class="row g-3 small">
          <div class="col-12 col-sm-6">
            <span class="text-ow-muted d-block">Nama Lengkap</span>
            <span class="fw-bold fs-6">{{ auth.user?.name }}</span>
          </div>
          <div class="col-12 col-sm-6">
            <span class="text-ow-muted d-block">Peran</span>
            <span class="badge bg-light text-dark border mt-1">{{
              ROLE_LABELS[auth.role] || auth.role
            }}</span>
          </div>
          <div class="col-12">
            <span class="text-ow-muted d-block">Email</span>
            <span class="fw-medium">{{ auth.user?.email }}</span>
          </div>
        </div>
      </div>

      <div class="ow-card p-4 mb-4">
        <h2 class="h5 mb-3">Ganti Kata Sandi</h2>
        <div v-if="errorMsg" class="alert alert-danger py-2 small">{{ errorMsg }}</div>

        <form @submit.prevent="handleChangePassword">
          <div class="mb-3">
            <label class="form-label">Kata Sandi Sekarang</label>
            <input v-model="currentPassword" type="password" class="form-control" required />
          </div>
          <div class="mb-3">
            <label class="form-label">Kata Sandi Baru</label>
            <input v-model="newPassword" type="password" class="form-control" required />
            <div class="form-text">Minimal 8 karakter, wajib memuat huruf dan angka.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Konfirmasi Kata Sandi Baru</label>
            <input
              v-model="newPasswordConfirmation"
              type="password"
              class="form-control"
              required
            />
          </div>
          <button type="submit" class="btn btn-ow-primary px-4" :disabled="saving">
            <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>
            Simpan
          </button>
        </form>
      </div>

      <div class="text-end">
        <button type="button" class="btn btn-outline-danger px-4" @click="handleLogout">
          <i class="bi bi-box-arrow-right me-1"></i> Keluar
        </button>
      </div>
    </div>
  </div>
</template>
