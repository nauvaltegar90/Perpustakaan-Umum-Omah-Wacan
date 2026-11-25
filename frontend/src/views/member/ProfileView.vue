<script setup>
import { reactive, ref, watchEffect } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import * as authService from '@/services/authService'
import StatusBadge from '@/components/StatusBadge.vue'
import { errorText, fieldErrors } from '@/utils/labels'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const profile = reactive({ phone: '', address: '' })
const pErr = ref({})
const pBusy = ref(false)
watchEffect(() => {
  profile.phone = auth.user?.member?.phone ?? ''
  profile.address = auth.user?.member?.address ?? ''
})

async function saveProfile() {
  pErr.value = {}
  if (!profile.phone.trim()) pErr.value.phone = 'Telepon wajib diisi.'
  if (!profile.address.trim()) pErr.value.address = 'Alamat wajib diisi.'
  if (Object.keys(pErr.value).length) return
  pBusy.value = true
  try {
    await authService.updateProfile({
      phone: profile.phone.trim(),
      address: profile.address.trim(),
    })
    await auth.fetchMe()
    ui.pushToast('success', 'Profil berhasil disimpan.')
  } catch (e) {
    pErr.value = fieldErrors(e)
    if (!e.handled) ui.pushToast('error', errorText(e))
  } finally {
    pBusy.value = false
  }
}

const pw = reactive({ current_password: '', new_password: '', new_password_confirmation: '' })
const wErr = ref({})
const wBusy = ref(false)
async function savePassword() {
  wErr.value = {}
  if (!pw.current_password) wErr.value.current_password = 'Kata sandi lama wajib diisi.'
  if (pw.new_password.length < 8) wErr.value.new_password = 'Kata sandi baru minimal 8 karakter.'
  if (pw.new_password !== pw.new_password_confirmation)
    wErr.value.new_password_confirmation = 'Konfirmasi tidak sama.'
  if (Object.keys(wErr.value).length) return
  wBusy.value = true
  try {
    await authService.changePassword({ ...pw })
    ui.pushToast('success', 'Kata sandi berhasil diperbarui.')
    Object.assign(pw, { current_password: '', new_password: '', new_password_confirmation: '' })
  } catch (e) {
    wErr.value = fieldErrors(e)
    if (!e.handled && !Object.keys(wErr.value).length) ui.pushToast('error', errorText(e))
  } finally {
    wBusy.value = false
  }
}

async function logout() {
  await auth.logout()
  ui.pushToast('success', 'Anda sudah keluar.')
  router.push({ name: 'login' })
}
</script>

<template>
  <div v-if="auth.user" class="mx-auto" style="max-width: 640px">
    <h1 class="ow-page-title mb-3">Profil</h1>
    <div class="ow-card mb-3">
      <dl class="row mb-0">
        <dt class="col-5">Nama</dt>
        <dd class="col-7">{{ auth.user.name }}</dd>
        <dt class="col-5">Email</dt>
        <dd class="col-7">{{ auth.user.email }}</dd>
        <dt class="col-5">Nomor anggota</dt>
        <dd class="col-7">{{ auth.user.member?.member_number }}</dd>
        <dt class="col-5">Status</dt>
        <dd class="col-7">
          <StatusBadge type="active" :value="auth.user.member?.status || 'active'" />
        </dd>
      </dl>
    </div>

    <form class="ow-card mb-3" novalidate @submit.prevent="saveProfile">
      <h2 class="h6">Kontak</h2>
      <div class="mb-3">
        <label for="phone" class="form-label">Telepon</label>
        <input
          id="phone"
          v-model="profile.phone"
          class="form-control"
          :class="{ 'is-invalid': pErr.phone }"
        />
        <div class="invalid-feedback">{{ pErr.phone }}</div>
      </div>
      <div class="mb-3">
        <label for="address" class="form-label">Alamat</label>
        <textarea
          id="address"
          v-model="profile.address"
          rows="2"
          class="form-control"
          :class="{ 'is-invalid': pErr.address }"
        ></textarea>
        <div class="invalid-feedback">{{ pErr.address }}</div>
      </div>
      <button class="btn btn-primary" :disabled="pBusy">
        <span v-if="pBusy" class="spinner-border spinner-border-sm"></span>Simpan
      </button>
    </form>

    <form class="ow-card mb-3" novalidate @submit.prevent="savePassword">
      <h2 class="h6">Ganti kata sandi</h2>
      <div class="mb-3">
        <label for="cp" class="form-label">Kata sandi lama</label>
        <input
          id="cp"
          v-model="pw.current_password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': wErr.current_password }"
          autocomplete="current-password"
        />
        <div class="invalid-feedback">{{ wErr.current_password }}</div>
      </div>
      <div class="mb-3">
        <label for="np" class="form-label">Kata sandi baru</label>
        <input
          id="np"
          v-model="pw.new_password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': wErr.new_password }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ wErr.new_password }}</div>
      </div>
      <div class="mb-3">
        <label for="npc" class="form-label">Ulangi kata sandi baru</label>
        <input
          id="npc"
          v-model="pw.new_password_confirmation"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': wErr.new_password_confirmation }"
          autocomplete="new-password"
        />
        <div class="invalid-feedback">{{ wErr.new_password_confirmation }}</div>
      </div>
      <button class="btn btn-primary" :disabled="wBusy">
        <span v-if="wBusy" class="spinner-border spinner-border-sm"></span>Simpan
      </button>
    </form>

    <button class="btn btn-outline-danger w-100" @click="logout">Keluar</button>
  </div>
</template>
