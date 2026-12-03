<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import * as authService from '@/services/authService'
import { errorText } from '@/utils/labels'
import BrandMark from '@/components/BrandMark.vue'

/*
 * Verifikasi email anggota daftar mandiri. Kode 6 digit dikirim saat daftar;
 * di sini dicocokkan, atau diminta ulang (jeda 60 detik, maks. 5 kali per jam).
 * Router mengalihkan seluruh /member ke halaman ini sampai email terverifikasi.
 */
const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const code = ref('')
const busy = ref(false)
const sending = ref(false)
const error = ref('')
const notice = ref('')
const codeInput = ref(null)

const waitUntil = ref(0)
const now = ref(Date.now())
let ticker

const maskedEmail = computed(() => {
  const email = auth.user?.email ?? ''
  const [name, domain] = email.split('@')
  if (!domain) return email
  const shown =
    name.length <= 2
      ? name[0]
      : `${name[0]}${'*'.repeat(Math.min(name.length - 2, 6))}${name.at(-1)}`
  return `${shown}@${domain}`
})
const waitLeft = computed(() => Math.max(0, Math.ceil((waitUntil.value - now.value) / 1000)))
const waitText = computed(() => {
  const m = Math.floor(waitLeft.value / 60)
  const s = waitLeft.value % 60
  return m ? `${m}:${String(s).padStart(2, '0')}` : `${s} detik`
})

function startWait(seconds) {
  waitUntil.value = Date.now() + seconds * 1000
  now.value = Date.now()
}

async function focusCode() {
  await nextTick()
  codeInput.value?.focus()
}

async function verify() {
  error.value = ''
  const digits = code.value.replace(/\D/g, '')
  if (digits.length !== 6) {
    error.value = 'Masukkan 6 digit kode dari email.'
    return
  }
  busy.value = true
  try {
    const user = await authService.verifyEmailCode(digits)
    auth.markEmailVerified(user)
    ui.pushToast('success', 'Email terverifikasi. Selamat datang di Omah Wacan.')
    router.replace({ name: 'member-home' })
  } catch (e) {
    error.value = errorText(e)
    code.value = ''
    focusCode()
  } finally {
    busy.value = false
  }
}

function onInput() {
  code.value = code.value.replace(/\D/g, '').slice(0, 6)
  if (code.value.length === 6 && !busy.value) verify()
}

async function resend() {
  error.value = ''
  notice.value = ''
  sending.value = true
  try {
    const data = await authService.sendEmailCode()
    notice.value = `Kode baru sudah dikirim ke ${maskedEmail.value}. Kode lama tidak berlaku lagi.`
    startWait(data.resend_after || 60)
    code.value = ''
    focusCode()
  } catch (e) {
    const d = e.response?.data
    if (d?.retry_after) startWait(d.retry_after)
    if (d?.code === 'EMAIL_ALREADY_VERIFIED') {
      await auth.fetchMe()
      router.replace({ name: 'member-home' })
      return
    }
    error.value = errorText(e)
  } finally {
    sending.value = false
  }
}

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}

onMounted(() => {
  // Baru daftar: kode sudah dikirim, jadi jeda kirim ulang dihitung dari saat itu.
  const sent = auth.emailOtp
  if (sent?.sent) {
    const left = (sent.resend_after || 60) - Math.floor((Date.now() - sent.at) / 1000)
    if (left > 0) startWait(left)
  } else if (sent && sent.sent === false) {
    error.value = sent.message || 'Email kode verifikasi gagal dikirim. Tekan "Kirim ulang kode".'
  }
  ticker = setInterval(() => (now.value = Date.now()), 1000)
  focusCode()
})
onUnmounted(() => clearInterval(ticker))
</script>

<template>
  <div class="d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="ow-card w-100 ow-verify" style="max-width: 440px">
      <div class="text-center mb-3">
        <router-link to="/" class="ow-brand d-inline-block" aria-label="Omah Wacan, ke beranda"
          ><BrandMark size="lg"
        /></router-link>
      </div>

      <h1 class="ow-verify__title">
        <i class="bi bi-envelope-check" aria-hidden="true"></i>Verifikasi email Anda
      </h1>
      <p class="ow-verify__lede">
        <template v-if="auth.emailOtp?.sent">
          Kami mengirim kode 6 digit ke <strong>{{ maskedEmail }}</strong
          >. Masukkan kode itu untuk membuka area anggota.
        </template>
        <template v-else>
          Masukkan kode 6 digit yang kami kirim ke <strong>{{ maskedEmail }}</strong
          >. Kalau belum menerima atau kodenya sudah kedaluwarsa, tekan
          <strong>Kirim ulang kode</strong>.
        </template>
      </p>

      <div v-if="error" class="alert alert-danger py-2" role="alert">{{ error }}</div>
      <div v-else-if="notice" class="alert alert-success py-2" role="status">{{ notice }}</div>

      <form novalidate @submit.prevent="verify">
        <label for="otp" class="form-label">Kode dari email</label>
        <input
          id="otp"
          ref="codeInput"
          v-model="code"
          type="text"
          inputmode="numeric"
          autocomplete="one-time-code"
          maxlength="6"
          placeholder="000000"
          class="form-control ow-verify__input mb-2"
          @input="onInput"
        />
        <p class="ow-verify__hint">
          Kode berlaku 10 menit. Tidak ada di kotak masuk? Periksa folder Spam atau Promosi.
        </p>
        <button type="submit" class="btn btn-primary w-100" :disabled="busy">
          <span v-if="busy" class="spinner-border spinner-border-sm"></span>Verifikasi
        </button>
      </form>

      <div class="ow-verify__links">
        <button
          type="button"
          class="btn btn-link btn-sm"
          :disabled="sending || waitLeft > 0"
          @click="resend"
        >
          <span v-if="sending" class="spinner-border spinner-border-sm"></span>
          {{ waitLeft > 0 ? `Kirim ulang kode (${waitText})` : 'Kirim ulang kode' }}
        </button>
        <button type="button" class="btn btn-link btn-sm" @click="logout">Keluar</button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.ow-verify__title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.25rem;
  margin-bottom: 0.4rem;
  color: var(--ow-tarum-dark);
}
.ow-verify__title .bi {
  color: var(--ow-tarum);
}
.ow-verify__lede {
  color: var(--ow-ink-soft);
  font-size: 0.925rem;
  margin-bottom: 1rem;
  overflow-wrap: anywhere;
}
.ow-verify__input {
  font-size: 1.35rem;
  letter-spacing: 0.3em;
  font-variant-numeric: tabular-nums;
  text-align: center;
}
.ow-verify__input::placeholder {
  opacity: 0.35;
}
.ow-verify__hint {
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
  margin-bottom: 1rem;
}
.ow-verify__links {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.25rem;
  margin-top: 0.6rem;
}
.ow-verify__links .btn-link {
  padding-inline: 0;
  color: var(--ow-tarum);
}
.ow-verify__links .btn-link:disabled {
  color: var(--ow-ink-soft);
}
</style>
