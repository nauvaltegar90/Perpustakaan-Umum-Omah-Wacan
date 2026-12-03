<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import * as captchaService from '@/services/captchaService'
import { loadRecaptcha } from '@/utils/recaptcha'

/*
 * CAPTCHA untuk login dan daftar. Server menentukan jenisnya (GET /api/captcha):
 *
 * - recaptcha: kotak centang Google reCAPTCHA v2. Setelah dicentang, Google memberi
 *   token; token itu diisi ke v-model dan diperiksa server ke Google saat formulir dikirim.
 * - math: soal hitung bergambar dari server. Jawabannya tidak pernah ada di browser.
 *
 * Satu token/soal hanya untuk satu percobaan, jadi induk memanggil refresh()
 * setiap kali pengiriman gagal.
 */
const props = defineProps({
  inputId: { type: String, default: 'captcha' },
  error: { type: String, default: '' },
})
const answer = defineModel({ type: String, default: '' })
const captchaId = defineModel('id', { type: String, default: '' })

const SITE_KEY = import.meta.env.VITE_RECAPTCHA_SITE_KEY

const driver = ref('')
const image = ref('')
const loading = ref(false)
const failed = ref('')
const box = ref(null)
let widgetId = null
let expiryTimer

// ---------------------------------------------------------------- reCAPTCHA
async function mountRecaptcha() {
  if (!SITE_KEY) {
    failed.value = 'Kunci reCAPTCHA belum diatur (VITE_RECAPTCHA_SITE_KEY).'
    return
  }
  try {
    const g = await loadRecaptcha()
    await nextTick()
    if (!box.value) return
    widgetId = g.render(box.value, {
      sitekey: SITE_KEY,
      callback: (token) => (answer.value = token),
      'expired-callback': () => (answer.value = ''),
      'error-callback': () => {
        answer.value = ''
        failed.value = 'Kotak "Saya bukan robot" gagal dimuat. Periksa koneksi internet.'
      },
    })
  } catch {
    failed.value =
      'Kotak "Saya bukan robot" gagal dimuat. Periksa koneksi internet, lalu muat ulang halaman.'
  }
}

// ---------------------------------------------------------------- soal hitung
async function loadMath(d) {
  captchaId.value = d.captcha_id
  image.value = d.image
  // Ganti sendiri sedikit sebelum kedaluwarsa, supaya halaman yang dibiarkan terbuka tetap bisa dipakai.
  expiryTimer = setTimeout(refresh, Math.max(30, d.expires_in - 15) * 1000)
}

// ---------------------------------------------------------------- umum
async function refresh() {
  clearTimeout(expiryTimer)
  answer.value = ''
  failed.value = ''
  if (driver.value === 'recaptcha') {
    if (widgetId !== null) window.grecaptcha?.reset(widgetId)
    return
  }
  loading.value = true
  try {
    const d = await captchaService.get()
    driver.value = d.driver
    if (d.driver === 'recaptcha') await mountRecaptcha()
    else await loadMath(d)
  } catch {
    failed.value = 'CAPTCHA gagal dimuat.'
    captchaId.value = ''
    image.value = ''
  } finally {
    loading.value = false
  }
}

// Pesan untuk induk bila formulir dikirim sebelum CAPTCHA diselesaikan.
const emptyMessage = computed(() =>
  driver.value === 'recaptcha'
    ? 'Centang kotak "Saya bukan robot" dulu.'
    : 'Jawab soal CAPTCHA dulu.',
)

onMounted(refresh)
onUnmounted(() => clearTimeout(expiryTimer))
defineExpose({ refresh, emptyMessage })
</script>

<template>
  <div class="ow-captcha">
    <!-- reCAPTCHA v2 -->
    <template v-if="driver === 'recaptcha'">
      <span class="form-label d-block">Verifikasi</span>
      <div ref="box" class="ow-captcha__recaptcha" :class="{ 'is-invalid': error }"></div>
      <p v-if="failed" class="ow-captcha__fail" role="alert">{{ failed }}</p>
      <div v-if="error" :id="`${props.inputId}-err`" class="invalid-feedback d-block" role="alert">
        {{ error }}
      </div>
    </template>

    <!-- Soal hitung bergambar -->
    <template v-else>
      <label :for="props.inputId" class="form-label">Hitung angka pada gambar</label>
      <div class="ow-captcha__row">
        <div class="ow-captcha__frame" :class="{ 'is-loading': loading }">
          <img
            v-if="image"
            :src="image"
            width="220"
            height="64"
            alt="Soal hitungan CAPTCHA. Jika sulit dibaca, tekan Soal lain."
          />
          <span v-else-if="failed" class="ow-captcha__msg">Soal gagal dimuat.</span>
          <span v-else class="ow-captcha__msg">Memuat soal…</span>
        </div>
        <button
          type="button"
          class="btn btn-outline-secondary btn-sm"
          :disabled="loading"
          @click="refresh"
        >
          <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>Soal lain
        </button>
      </div>
      <input
        :id="props.inputId"
        v-model="answer"
        type="text"
        inputmode="numeric"
        maxlength="3"
        autocomplete="off"
        placeholder="Jawaban"
        class="form-control ow-captcha__input"
        :class="{ 'is-invalid': error }"
        :aria-describedby="error ? `${props.inputId}-err` : undefined"
      />
      <div :id="`${props.inputId}-err`" class="invalid-feedback">{{ error }}</div>
    </template>
  </div>
</template>

<style scoped>
/* Kotak Google lebarnya tetap 304px; tinggi disiapkan agar formulir tidak melompat saat dimuat. */
.ow-captcha__recaptcha {
  min-height: 78px;
}
@media (max-width: 359.98px) {
  .ow-captcha__recaptcha {
    transform: scale(0.88);
    transform-origin: 0 0;
  }
}
.ow-captcha__fail {
  margin: 0.4rem 0 0;
  font-size: 0.875rem;
  color: var(--ow-bata);
}
.ow-captcha__row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.6rem;
}
.ow-captcha__frame {
  width: 220px;
  max-width: 100%;
  aspect-ratio: 220 / 64;
  display: grid;
  place-items: center;
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  overflow: hidden;
  background: #f4efe4;
}
.ow-captcha__frame img {
  display: block;
  width: 100%;
  height: auto;
}
.ow-captcha__frame.is-loading img {
  opacity: 0.4;
}
.ow-captcha__msg {
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-captcha__input {
  max-width: 220px;
  font-variant-numeric: tabular-nums;
}
</style>
