<script setup>
import { computed, reactive, ref, watchEffect } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import * as authService from '@/services/authService'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { errorText, fieldErrors } from '@/utils/labels'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const member = computed(() => auth.user?.member ?? {})

const profile = reactive({ phone: '', address: '' })
const pErr = ref({})
const pBusy = ref(false)
watchEffect(() => {
  profile.phone = member.value.phone ?? ''
  profile.address = member.value.address ?? ''
})
const profileChanged = computed(
  () =>
    profile.phone.trim() !== (member.value.phone ?? '') ||
    profile.address.trim() !== (member.value.address ?? ''),
)

async function saveProfile() {
  pErr.value = {}
  if (!profile.phone.trim()) pErr.value.phone = 'Isi nomor telepon.'
  if (!profile.address.trim()) pErr.value.address = 'Isi alamat.'
  if (Object.keys(pErr.value).length) return
  pBusy.value = true
  try {
    await authService.updateProfile({
      phone: profile.phone.trim(),
      address: profile.address.trim(),
    })
    await auth.fetchMe()
    ui.pushToast('success', 'Kontak disimpan.')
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
  if (!pw.current_password) wErr.value.current_password = 'Isi kata sandi yang sekarang.'
  if (pw.new_password.length < 8) wErr.value.new_password = 'Kata sandi baru minimal 8 karakter.'
  if (pw.new_password !== pw.new_password_confirmation)
    wErr.value.new_password_confirmation = 'Isinya belum sama dengan kata sandi baru.'
  if (Object.keys(wErr.value).length) return
  wBusy.value = true
  try {
    await authService.changePassword({ ...pw })
    ui.pushToast('success', 'Kata sandi diganti.')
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
  ui.pushToast('success', 'Kamu sudah keluar.')
  router.push({ name: 'login' })
}
</script>

<template>
  <div v-if="auth.user">
    <PageHeader title="Profil" :crumbs="[{ label: 'Beranda', to: '/member' }, { label: 'Profil' }]">
      <template #lede>Data keanggotaan, kontak, dan kata sandi.</template>
    </PageHeader>

    <div class="ow-profile">
      <!-- Kartu anggota: nomor anggota dipakai petugas untuk mencari pesananmu. -->
      <aside class="ow-member">
        <div class="ow-member__top">
          <span class="ow-member__org">Kartu anggota Omah Wacan</span>
          <StatusBadge type="active" :value="member.status || 'active'" />
        </div>
        <p class="ow-member__name">{{ auth.user.name }}</p>
        <p class="ow-member__numlabel">Nomor anggota</p>
        <p class="ow-member__num">{{ member.member_number }}</p>
        <p class="ow-member__hint">Petugas memakai nomor ini untuk mencari pesananmu di meja.</p>
        <dl class="ow-member__facts">
          <dt>Email</dt>
          <dd>{{ auth.user.email }}</dd>
        </dl>
        <p class="ow-member__hint mb-0">
          Nama dan email hanya bisa diubah petugas.
        </p>
      </aside>

      <div class="ow-forms">
        <form class="ow-form" novalidate @submit.prevent="saveProfile">
          <h2 class="ow-form__title">Kontak</h2>
          <p class="ow-form__desc">Dipakai petugas bila perlu menghubungimu soal pesanan.</p>
          <div class="mb-3">
            <label for="phone" class="form-label">Nomor telepon</label>
            <input
              id="phone"
              v-model="profile.phone"
              type="tel"
              inputmode="tel"
              autocomplete="tel"
              class="form-control"
              :class="{ 'is-invalid': pErr.phone }"
              :aria-describedby="pErr.phone ? 'phone-err' : undefined"
            />
            <div id="phone-err" class="invalid-feedback">{{ pErr.phone }}</div>
          </div>
          <div class="mb-3">
            <label for="address" class="form-label">Alamat</label>
            <textarea
              id="address"
              v-model="profile.address"
              rows="3"
              autocomplete="street-address"
              class="form-control"
              :class="{ 'is-invalid': pErr.address }"
              :aria-describedby="pErr.address ? 'address-err' : undefined"
            ></textarea>
            <div id="address-err" class="invalid-feedback">{{ pErr.address }}</div>
          </div>
          <button class="btn btn-primary" :disabled="pBusy || !profileChanged">
            <span v-if="pBusy" class="spinner-border spinner-border-sm" aria-hidden="true"></span>Simpan kontak
          </button>
        </form>

        <form class="ow-form" novalidate @submit.prevent="savePassword">
          <h2 class="ow-form__title">Ganti kata sandi</h2>
          <p class="ow-form__desc">Minimal 8 karakter.</p>
          <div class="mb-3">
            <label for="cp" class="form-label">Kata sandi sekarang</label>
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
          <div class="ow-form__pair">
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
          </div>
          <button class="btn btn-primary" :disabled="wBusy">
            <span v-if="wBusy" class="spinner-border spinner-border-sm" aria-hidden="true"></span>Ganti kata sandi
          </button>
        </form>

        <div class="ow-logout">
          <button type="button" class="btn btn-outline-danger" @click="logout">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>Keluar dari akun
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.ow-profile {
  display: grid;
  grid-template-columns: minmax(260px, 340px) minmax(0, 1fr);
  gap: 2rem 3rem;
  align-items: start;
}
@media (max-width: 767.98px) {
  .ow-profile {
    grid-template-columns: 1fr;
  }
}

/* Kartu anggota: kain tarum seperti sampul buku di katalog. */
.ow-member {
  position: relative;
  overflow: hidden;
  padding: 1.25rem 1.35rem 1.35rem;
  border-radius: 10px;
  background-color: var(--ow-tarum);
  background-image:
    repeating-linear-gradient(0deg, rgba(255, 255, 255, 0.035) 0 1px, transparent 1px 3px),
    repeating-linear-gradient(90deg, rgba(0, 0, 0, 0.05) 0 1px, transparent 1px 3px);
  color: #eef0f6;
}
.ow-member__top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
}
.ow-member__org {
  font-size: 0.8rem;
  color: rgba(238, 240, 246, 0.72);
}
.ow-member__name {
  margin: 1.5rem 0 0;
  font-family: var(--ow-font-display);
  font-size: 1.4rem;
  font-weight: 600;
  line-height: 1.2;
  color: #fff;
}
.ow-member__numlabel {
  margin: 1.1rem 0 0;
  font-size: 0.8rem;
  color: rgba(238, 240, 246, 0.72);
}
.ow-member__num {
  margin: 0;
  font-family: var(--ow-font-display);
  font-size: 2rem;
  font-weight: 600;
  letter-spacing: 0.02em;
  font-variant-numeric: lining-nums tabular-nums;
  color: #e8c79f;
}
.ow-member__hint {
  margin: 0.35rem 0 0;
  font-size: 0.825rem;
  color: rgba(238, 240, 246, 0.72);
}
.ow-member__facts {
  margin: 1.1rem 0 0;
  padding-top: 0.9rem;
  border-top: 1px solid rgba(255, 255, 255, 0.14);
  font-size: 0.9rem;
}
.ow-member__facts dt {
  font-weight: 400;
  font-size: 0.8rem;
  color: rgba(238, 240, 246, 0.72);
}
.ow-member__facts dd {
  margin: 0;
  word-break: break-all;
  color: #fff;
}

.ow-forms {
  display: flex;
  flex-direction: column;
  gap: 2.25rem;
  max-width: 560px;
}
.ow-form + .ow-form {
  padding-top: 2.25rem;
  border-top: 1px solid var(--ow-line);
}
.ow-form__title {
  margin: 0;
  font-size: 1.3rem;
}
.ow-form__desc {
  margin: 0.2rem 0 1rem;
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
}
.ow-form__pair {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0 1rem;
}
@media (max-width: 575.98px) {
  .ow-form__pair {
    grid-template-columns: 1fr;
  }
}
.ow-form .form-control {
  background: var(--ow-surface);
}
.ow-logout {
  padding-top: 1.5rem;
  border-top: 1px solid var(--ow-line);
}
</style>
