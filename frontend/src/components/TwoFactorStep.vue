<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import * as authService from '@/services/authService'
import { errorText } from '@/utils/labels'

/*
 * Tahap kedua login admin, tampil di kartu login setelah sandi benar.
 *
 * mode "challenge": ketik kode 6 digit dari aplikasi authenticator (atau kode cadangan).
 * mode "setup"    : login admin pertama. Pindai QR → ketik kode pertama → simpan
 *                   8 kode cadangan → baru masuk. Token dari server ditahan sampai
 *                   admin menyatakan kode cadangan sudah disimpan.
 *
 * emit done(user): sudah masuk. emit restart(pesan): tiket habis, kembali ke form login.
 */
const props = defineProps({
  ticket: { type: String, required: true },
  mode: { type: String, required: true },
})
const emit = defineEmits(['done', 'restart'])
const auth = useAuthStore()

const code = ref('')
const recovery = ref('')
const useRecovery = ref(false)
const busy = ref(false)
const error = ref('')
const codeInput = ref(null)

// setup
const setup = ref(null)
const setupFailed = ref(false)
const pending = ref(null) // balasan confirm (token + kode cadangan), belum dipakai masuk
const saved = ref(false)
const copied = ref(false)

const isSetup = computed(() => props.mode === 'setup')
const digits = computed(() => code.value.replace(/\D/g, ''))

async function loadSetup() {
  setupFailed.value = false
  try {
    setup.value = await authService.twoFactorSetup(props.ticket)
    await focusCode()
  } catch (e) {
    if (!expired(e)) setupFailed.value = true
  }
}

async function focusCode() {
  await nextTick()
  codeInput.value?.focus()
}

/** Tiket habis atau terlalu banyak salah: kembali ke form login. */
function expired(e) {
  const c = e?.response?.data?.code
  if (c === 'TWO_FACTOR_TICKET_EXPIRED' || c === 'TWO_FACTOR_TOO_MANY_ATTEMPTS') {
    emit('restart', errorText(e))
    return true
  }
  return false
}

function failed(e) {
  if (expired(e)) return
  const d = e?.response?.data
  error.value =
    d?.code === 'TWO_FACTOR_CODE_INVALID' && d.attempts_left
      ? `${d.message} Sisa ${d.attempts_left} percobaan.`
      : errorText(e)
  code.value = ''
  recovery.value = ''
  focusCode()
}

async function submit() {
  error.value = ''
  if (useRecovery.value) {
    if (recovery.value.replace(/[^a-z0-9]/gi, '').length < 8) {
      error.value = 'Kode cadangan terdiri dari 8 huruf/angka, contoh K7QM-2XPA.'
      return
    }
  } else if (digits.value.length !== 6) {
    error.value = 'Masukkan 6 digit kode dari aplikasi authenticator.'
    return
  }

  busy.value = true
  try {
    if (isSetup.value) {
      pending.value = await authService.twoFactorConfirm(props.ticket, digits.value)
    } else {
      const data = await authService.twoFactorChallenge(
        useRecovery.value
          ? { ticket: props.ticket, recovery_code: recovery.value }
          : { ticket: props.ticket, code: digits.value },
      )
      emit('done', auth.start(data))
    }
  } catch (e) {
    failed(e)
  } finally {
    busy.value = false
  }
}

// Kode 6 digit lengkap → kirim otomatis (juga saat ditempel).
function onCodeInput() {
  code.value = digits.value.slice(0, 6)
  if (code.value.length === 6 && !busy.value) submit()
}

function toggleRecovery() {
  useRecovery.value = !useRecovery.value
  error.value = ''
  focusCode()
}

const recoveryText = computed(() =>
  pending.value
    ? [
        'Kode cadangan 2FA Omah Wacan',
        `Akun: ${pending.value.user.email}`,
        'Setiap kode hanya bisa dipakai sekali.',
        '',
        ...pending.value.recovery_codes,
      ].join('\n')
    : '',
)

async function copyCodes() {
  try {
    await navigator.clipboard.writeText(recoveryText.value)
    copied.value = true
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    copied.value = false
  }
}

function downloadCodes() {
  const url = URL.createObjectURL(new Blob([recoveryText.value + '\n'], { type: 'text/plain' }))
  const a = document.createElement('a')
  a.href = url
  a.download = 'kode-cadangan-omah-wacan.txt'
  a.click()
  URL.revokeObjectURL(url)
}

function finish() {
  emit('done', auth.start(pending.value))
}

onMounted(() => (isSetup.value ? loadSetup() : focusCode()))
</script>

<template>
  <div class="ow-2fa">
    <!-- Setelah aktivasi: kode cadangan, sekali tampil -->
    <template v-if="pending">
      <h1 class="ow-2fa__title"><i class="bi bi-shield-check" aria-hidden="true"></i>2FA aktif</h1>
      <p class="ow-2fa__lede">
        Simpan 8 kode cadangan ini di tempat aman. Pakai salah satunya bila HP tidak ada. Setiap
        kode hanya berlaku sekali, dan daftar ini <strong>tidak akan ditampilkan lagi</strong>.
      </p>
      <ol class="ow-2fa__codes" aria-label="Kode cadangan">
        <li v-for="c in pending.recovery_codes" :key="c">{{ c }}</li>
      </ol>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-outline-secondary btn-sm" @click="copyCodes">
          <i :class="['bi', copied ? 'bi-check2' : 'bi-clipboard']" aria-hidden="true"></i
          >{{ copied ? 'Tersalin' : 'Salin semua' }}
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm" @click="downloadCodes">
          <i class="bi bi-download" aria-hidden="true"></i>Unduh .txt
        </button>
      </div>
      <div class="form-check mb-3">
        <input id="tfa-saved" v-model="saved" class="form-check-input" type="checkbox" />
        <label class="form-check-label" for="tfa-saved">Saya sudah menyimpan kode cadangan.</label>
      </div>
      <button type="button" class="btn btn-primary w-100" :disabled="!saved" @click="finish">
        Masuk ke Panel
      </button>
    </template>

    <!-- Kode 6 digit (login biasa atau konfirmasi aktivasi) -->
    <form v-else novalidate @submit.prevent="submit">
      <template v-if="isSetup">
        <h1 class="ow-2fa__title">
          <i class="bi bi-shield-lock" aria-hidden="true"></i>Aktifkan verifikasi dua langkah
        </h1>
        <p class="ow-2fa__lede">
          Akun admin wajib memakai 2FA. Cukup sekali di awal, lalu setiap login diminta kode dari
          HP.
        </p>
        <ol class="ow-2fa__steps">
          <li>
            Buka aplikasi authenticator di HP (Google Authenticator, Microsoft Authenticator, atau
            Aegis), lalu pilih tambah akun dengan <strong>pindai QR</strong>.
          </li>
          <li>
            Arahkan kamera aplikasi ke QR ini:
            <div class="ow-2fa__qr">
              <img v-if="setup" :src="setup.qr" width="180" height="180" alt="QR aktivasi 2FA" />
              <span v-else-if="setupFailed" class="ow-2fa__muted">
                QR gagal dimuat.
                <button type="button" class="btn btn-link btn-sm p-0" @click="loadSetup">
                  Coba lagi
                </button>
              </span>
              <span v-else class="spinner-border spinner-border-sm" aria-label="Memuat QR"></span>
            </div>
            <details v-if="setup" class="ow-2fa__manual">
              <summary>Tidak bisa memindai? Ketik kunci ini</summary>
              <p class="mb-1">
                Akun <strong>{{ setup.account }}</strong
                >, jenis <strong>berbasis waktu</strong>:
              </p>
              <code>{{ setup.secret }}</code>
            </details>
          </li>
          <li>Ketik kode 6 digit yang muncul di aplikasi.</li>
        </ol>
      </template>
      <template v-else>
        <h1 class="ow-2fa__title">
          <i class="bi bi-shield-lock" aria-hidden="true"></i>Verifikasi dua langkah
        </h1>
        <p class="ow-2fa__lede">
          {{
            useRecovery
              ? 'Masukkan salah satu kode cadangan yang Anda simpan saat mengaktifkan 2FA.'
              : 'Buka aplikasi authenticator di HP, lalu masukkan kode 6 digit untuk Omah Wacan.'
          }}
        </p>
      </template>

      <div v-if="error" class="alert alert-danger py-2" role="alert">{{ error }}</div>

      <div class="mb-3">
        <template v-if="useRecovery">
          <label for="tfa-recovery" class="form-label">Kode cadangan</label>
          <input
            id="tfa-recovery"
            ref="codeInput"
            v-model="recovery"
            type="text"
            autocomplete="off"
            autocapitalize="characters"
            spellcheck="false"
            maxlength="12"
            placeholder="XXXX-XXXX"
            class="form-control ow-2fa__input"
          />
        </template>
        <template v-else>
          <label for="tfa-code" class="form-label">Kode 6 digit</label>
          <input
            id="tfa-code"
            ref="codeInput"
            v-model="code"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            maxlength="7"
            placeholder="000000"
            class="form-control ow-2fa__input"
            :disabled="isSetup && !setup"
            @input="onCodeInput"
          />
        </template>
      </div>

      <button type="submit" class="btn btn-primary w-100" :disabled="busy || (isSetup && !setup)">
        <span v-if="busy" class="spinner-border spinner-border-sm"></span
        >{{ isSetup ? 'Aktifkan 2FA' : 'Verifikasi' }}
      </button>

      <div class="ow-2fa__links">
        <button v-if="!isSetup" type="button" class="btn btn-link btn-sm" @click="toggleRecovery">
          {{ useRecovery ? 'Pakai kode dari aplikasi' : 'HP tidak ada? Pakai kode cadangan' }}
        </button>
        <button type="button" class="btn btn-link btn-sm" @click="emit('restart', '')">
          Kembali ke login
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.ow-2fa__title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.25rem;
  margin-bottom: 0.4rem;
  color: var(--ow-tarum-dark);
}
.ow-2fa__title .bi {
  color: var(--ow-tarum);
}
.ow-2fa__lede {
  color: var(--ow-ink-soft);
  font-size: 0.925rem;
  margin-bottom: 1rem;
}
.ow-2fa__steps {
  padding-left: 1.2rem;
  font-size: 0.925rem;
  margin-bottom: 1rem;
}
.ow-2fa__steps li + li {
  margin-top: 0.6rem;
}
.ow-2fa__qr {
  margin-top: 0.4rem;
  width: 196px;
  height: 196px;
  display: grid;
  place-items: center;
  padding: 8px;
  border: 1px solid var(--ow-line);
  border-radius: 10px;
  background: #fff;
}
.ow-2fa__qr img {
  display: block;
  width: 180px;
  height: 180px;
}
.ow-2fa__muted {
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
  text-align: center;
}
.ow-2fa__manual {
  margin-top: 0.5rem;
  font-size: 0.85rem;
}
.ow-2fa__manual summary {
  cursor: pointer;
  color: var(--ow-tarum);
}
.ow-2fa__manual code {
  display: inline-block;
  padding: 0.3rem 0.5rem;
  border-radius: 6px;
  background: var(--ow-tarum-tint);
  color: var(--ow-tarum-dark);
  font-size: 0.85rem;
  word-break: break-all;
}
.ow-2fa__input {
  font-size: 1.35rem;
  letter-spacing: 0.3em;
  font-variant-numeric: tabular-nums;
  text-align: center;
}
.ow-2fa__input::placeholder {
  letter-spacing: 0.3em;
  opacity: 0.35;
}
.ow-2fa__links {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.25rem;
  margin-top: 0.6rem;
}
.ow-2fa__links .btn-link {
  padding-inline: 0;
  color: var(--ow-tarum);
}
.ow-2fa__codes {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.4rem 1rem;
  list-style: none;
  padding: 0.85rem 1rem;
  margin-bottom: 0.75rem;
  border: 1px dashed rgba(36, 91, 69, 0.45);
  border-radius: 10px;
  background: var(--ow-tarum-tint);
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 1rem;
  letter-spacing: 0.06em;
  color: var(--ow-tarum-dark);
  text-align: center;
}
</style>
