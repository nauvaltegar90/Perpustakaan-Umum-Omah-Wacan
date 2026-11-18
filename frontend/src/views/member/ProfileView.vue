<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import authService from '@/services/authService'
import StatusBadge from '@/components/StatusBadge.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const loading = ref(true)
const phone = ref('')
const address = ref('')
const savingProfile = ref(false)
const profileErrors = ref({})

const currentPassword = ref('')
const newPassword = ref('')
const newPasswordConfirmation = ref('')
const savingPassword = ref(false)
const passwordError = ref('')
const passwordErrors = ref({})

onMounted(async () => {
  try {
    const user = await auth.fetchMe()
    phone.value = user?.member?.phone || ''
    address.value = user?.member?.address || ''
  } finally {
    loading.value = false
  }
})

async function handleSaveProfile() {
  profileErrors.value = {}
  savingProfile.value = true
  try {
    await authService.updateProfile({
      phone: phone.value.trim() || null,
      address: address.value.trim() || null,
    })
    await auth.fetchMe()
    ui.pushToast('success', 'Perubahan disimpan.')
  } catch (err) {
    if (err.response?.status === 422) {
      profileErrors.value = err.response.data.errors || {}
      ui.pushToast('danger', err.response.data.message || 'Periksa kembali isian profil.')
    }
  } finally {
    savingProfile.value = false
  }
}

async function handleChangePassword() {
  passwordError.value = ''
  passwordErrors.value = {}

  if (!currentPassword.value || !newPassword.value) {
    passwordError.value = 'Kata sandi lama dan baru wajib diisi.'
    return
  }
  if (
    newPassword.value.length < 8 ||
    !/[A-Za-z]/.test(newPassword.value) ||
    !/\d/.test(newPassword.value)
  ) {
    passwordError.value = 'Kata sandi minimal 8 karakter dan harus memuat huruf dan angka.'
    return
  }
  if (newPassword.value !== newPasswordConfirmation.value) {
    passwordError.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }

  savingPassword.value = true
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
    passwordError.value = err.response?.data?.message || 'Gagal mengganti kata sandi.'
    passwordErrors.value = err.response?.data?.errors || {}
  } finally {
    savingPassword.value = false
  }
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      <LoadingSpinner v-if="loading" />

      <div v-else-if="auth.user" class="d-flex flex-column gap-4">
        <!-- Data Keanggotaan -->
        <div class="ow-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 mb-0" style="color: var(--ow-primary)">Profil Anggota</h1>
            <StatusBadge v-if="auth.user.member" type="member" :value="auth.user.member.status" />
          </div>

          <div class="row g-3 mb-4 small">
            <div class="col-12 col-sm-6">
              <span class="text-ow-muted d-block">Nama Lengkap</span>
              <span class="fw-bold fs-6">{{ auth.user.name }}</span>
            </div>
            <div class="col-12 col-sm-6">
              <span class="text-ow-muted d-block">Nomor Anggota</span>
              <span class="fw-bold fs-6">{{ auth.user.member?.member_number || '-' }}</span>
            </div>
            <div class="col-12">
              <span class="text-ow-muted d-block">Email</span>
              <span class="fw-medium">{{ auth.user.email }}</span>
            </div>
          </div>

          <form @submit.prevent="handleSaveProfile">
            <div class="mb-3">
              <label class="form-label">Nomor Telepon</label>
              <input
                v-model="phone"
                type="text"
                class="form-control"
                :class="{ 'is-invalid': profileErrors.phone }"
                placeholder="0812..."
              />
              <div v-if="profileErrors.phone" class="invalid-feedback">
                {{ profileErrors.phone }}
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Alamat</label>
              <textarea
                v-model="address"
                class="form-control"
                rows="2"
                :class="{ 'is-invalid': profileErrors.address }"
              ></textarea>
              <div v-if="profileErrors.address" class="invalid-feedback">
                {{ profileErrors.address }}
              </div>
            </div>
            <button type="submit" class="btn btn-ow-primary px-4" :disabled="savingProfile">
              <span v-if="savingProfile" class="spinner-border spinner-border-sm me-2"></span>
              Simpan
            </button>
          </form>
        </div>

        <!-- Ganti Kata Sandi -->
        <div class="ow-card p-4">
          <h2 class="h5 mb-3">Ganti Kata Sandi</h2>
          <div v-if="passwordError" class="alert alert-danger py-2 small">{{ passwordError }}</div>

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
            <button type="submit" class="btn btn-ow-primary px-4" :disabled="savingPassword">
              <span v-if="savingPassword" class="spinner-border spinner-border-sm me-2"></span>
              Simpan
            </button>
          </form>
        </div>

        <!-- Tombol Keluar (penting untuk pengguna ponsel) -->
        <div class="text-end">
          <button type="button" class="btn btn-outline-danger px-4" @click="handleLogout">
            <i class="bi bi-box-arrow-right me-1"></i> Keluar
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
