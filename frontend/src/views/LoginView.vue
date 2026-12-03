<script setup>
import { computed, onUnmounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { homeFor } from '@/router'
import { errorText, fieldErrors } from '@/utils/labels'
import BrandMark from '@/components/BrandMark.vue'
import CaptchaField from '@/components/CaptchaField.vue'
import TwoFactorStep from '@/components/TwoFactorStep.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const show = ref(false)
const busy = ref(false)
const error = ref('')
const errs = ref({})
const captcha = ref(null)
const captchaId = ref('')
const captchaAnswer = ref('')
const twoFactor = ref(null) // { mode: 'challenge' | 'setup', ticket } setelah sandi admin benar

function validate() {
  const e = {}
  if (!email.value.trim()) e.email = 'Email wajib diisi.'
  else if (!/^\S+@\S+\.\S+$/.test(email.value.trim())) e.email = 'Format email tidak benar.'
  if (!password.value) e.password = 'Kata sandi wajib diisi.'
  if (!captchaAnswer.value.trim())
    e.captcha = captcha.value?.emptyMessage ?? 'Selesaikan CAPTCHA dulu.'
  errs.value = e
  return !Object.keys(e).length
}

/*
 * Kunci sementara dari server (LOGIN_LOCKED, retry_after detik). Berlaku untuk email
 * yang dikunci saja: kalau email diganti, tombol Masuk aktif lagi.
 */
const lock = ref(null) // { email, until }
const now = ref(Date.now())
let ticker

const lockLeft = computed(() => {
  if (!lock.value || lock.value.email !== email.value.trim().toLowerCase()) return 0
  return Math.max(0, Math.ceil((lock.value.until - now.value) / 1000))
})
const lockText = computed(() => {
  const m = Math.floor(lockLeft.value / 60)
  const s = lockLeft.value % 60
  return m ? `${m}:${String(s).padStart(2, '0')}` : `${s} detik`
})

function startLock(seconds) {
  error.value = ''
  lock.value = {
    email: email.value.trim().toLowerCase(),
    until: Date.now() + (seconds || 60) * 1000,
  }
  now.value = Date.now()
  clearInterval(ticker)
  ticker = setInterval(() => {
    now.value = Date.now()
    if (lock.value && now.value >= lock.value.until) {
      clearInterval(ticker)
      lock.value = null
    }
  }, 1000)
}
onUnmounted(() => clearInterval(ticker))

async function submit() {
  error.value = ''
  if (lockLeft.value) return
  if (!validate()) return
  busy.value = true
  try {
    const result = await auth.login(email.value.trim(), password.value, {
      captcha_id: captchaId.value,
      captcha_answer: captchaAnswer.value.trim(),
    })
    // Admin: sandi benar, lanjut ke kode 2FA sebelum benar-benar masuk.
    if (result.twoFactor) twoFactor.value = result.twoFactor
    else enter(result.user)
  } catch (e) {
    const fe = fieldErrors(e)
    const data = e.response?.data
    if (fe.captcha_answer || fe.captcha_id)
      errs.value = { captcha: fe.captcha_answer || fe.captcha_id }
    else if (data?.code === 'LOGIN_LOCKED') startLock(data.retry_after)
    else if (e.response?.status === 422)
      error.value = data?.message || 'Email atau kata sandi salah.'
    else if (!e.handled) error.value = errorText(e)
    else if (e.response?.status === 403) error.value = e.response.data?.message || errorText(e)
    // Satu soal hanya untuk satu percobaan: apa pun hasilnya, ganti soal.
    captcha.value?.refresh()
  } finally {
    busy.value = false
  }
}

function enter(user) {
  const redirect = route.query.redirect
  router.push(
    typeof redirect === 'string' && redirect.startsWith('/') ? redirect : homeFor(user.role),
  )
}

/** Dari layar 2FA kembali ke form: sandi dan CAPTCHA diisi ulang (CaptchaField dimuat ulang). */
function restart(message) {
  twoFactor.value = null
  password.value = ''
  captchaAnswer.value = ''
  error.value = message
}
</script>

<template>
  <div class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div v-if="twoFactor" class="ow-card w-100" style="max-width: 420px">
      <div class="text-center mb-3">
        <BrandMark size="lg" />
      </div>
      <TwoFactorStep
        :key="twoFactor.ticket"
        :ticket="twoFactor.ticket"
        :mode="twoFactor.mode"
        @done="enter"
        @restart="restart"
      />
    </div>
    <form v-else class="ow-card w-100" style="max-width: 420px" novalidate @submit.prevent="submit">
      <div class="text-center mb-3">
        <router-link to="/" class="ow-brand d-inline-block mb-1" aria-label="Omah Wacan, ke beranda"
          ><BrandMark size="lg"
        /></router-link>
        <div class="text-muted">Masuk ke akun Anda</div>
      </div>
      <div v-if="lockLeft" class="alert alert-warning ow-lock" role="alert">
        <i class="bi bi-lock-fill" aria-hidden="true"></i>
        <div>
          <strong>Akun dikunci sementara.</strong> Terlalu banyak sandi salah. Coba lagi dalam
          <span class="ow-lock__time">{{ lockText }}</span
          >.
        </div>
      </div>
      <div v-else-if="error" class="alert alert-danger" role="alert">{{ error }}</div>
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
      <CaptchaField
        ref="captcha"
        v-model="captchaAnswer"
        v-model:id="captchaId"
        input-id="lcaptcha"
        :error="errs.captcha"
        class="mb-3"
      />
      <button type="submit" class="btn btn-primary w-100" :disabled="busy || lockLeft > 0">
        <span v-if="busy" class="spinner-border spinner-border-sm"></span
        >{{ lockLeft ? `Tunggu ${lockText}` : 'Masuk' }}
      </button>
      <p class="small text-muted text-center mt-3 mb-0">
        Belum punya akun? <router-link to="/daftar">Daftar sebagai anggota</router-link>
      </p>
    </form>
  </div>
</template>

<style scoped>
.ow-lock {
  display: flex;
  gap: 0.6rem;
  align-items: flex-start;
}
.ow-lock .bi {
  margin-top: 0.15rem;
}
.ow-lock__time {
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}
</style>
