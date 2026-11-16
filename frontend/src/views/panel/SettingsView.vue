<script setup>
import { ref, onMounted } from 'vue'
import { useUiStore } from '@/stores/ui'
import settingService from '@/services/settingService'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'

const ui = useUiStore()

const loading = ref(true)
const error = ref('')
const saving = ref(false)
const formError = ref('')

const form = ref({
  loan_days: 7,
  pickup_days: 2,
  max_books: 3,
  late_fine_per_day: 1000,
  damaged_fine: 50000,
  lost_fine: 200000,
  opening_time: '07:00',
  closing_time: '22:00',
})

async function loadSettings() {
  loading.value = true
  error.value = ''
  try {
    const res = await settingService.get()
    if (res.data?.data) {
      form.value = { ...form.value, ...res.data.data }
    }
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

async function handleSubmit() {
  formError.value = ''
  if (form.value.closing_time <= form.value.opening_time) {
    formError.value = 'Jam tutup harus lebih besar dari jam buka.'
    return
  }

  saving.value = true
  try {
    await settingService.update({
      loan_days: Number(form.value.loan_days),
      pickup_days: Number(form.value.pickup_days),
      max_books: Number(form.value.max_books),
      late_fine_per_day: Number(form.value.late_fine_per_day),
      damaged_fine: Number(form.value.damaged_fine),
      lost_fine: Number(form.value.lost_fine),
      opening_time: String(form.value.opening_time).slice(0, 5),
      closing_time: String(form.value.closing_time).slice(0, 5),
    })
    ui.pushToast('success', 'Perubahan disimpan.')
    await loadSettings()
  } catch (err) {
    formError.value = err.response?.data?.message || 'Gagal menyimpan pengaturan.'
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>

<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      <div class="mb-4">
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Pengaturan Perpustakaan</h1>
        <p class="text-ow-muted mb-0">
          Perubahan hanya berlaku untuk transaksi baru. Denda yang sudah tercatat tidak ikut
          berubah.
        </p>
      </div>

      <LoadingSpinner v-if="loading" />
      <AlertMessage v-else-if="error" :message="error" retryable @retry="loadSettings" />

      <div v-else class="ow-card p-4">
        <div v-if="formError" class="alert alert-danger py-2 small">{{ formError }}</div>

        <form @submit.prevent="handleSubmit">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <label class="form-label">Lama pinjam (hari)</label>
              <input
                v-model.number="form.loan_days"
                type="number"
                min="1"
                max="60"
                class="form-control"
                required
              />
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label">Batas ambil (hari)</label>
              <input
                v-model.number="form.pickup_days"
                type="number"
                min="1"
                max="30"
                class="form-control"
                required
              />
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label">Maksimal buku</label>
              <input
                v-model.number="form.max_books"
                type="number"
                min="1"
                max="10"
                class="form-control"
                required
              />
            </div>

            <div class="col-12 col-md-4">
              <label class="form-label">Tarif denda terlambat / hari (Rp)</label>
              <input
                v-model.number="form.late_fine_per_day"
                type="number"
                min="0"
                max="100000"
                class="form-control"
                required
              />
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label">Denda rusak (Rp)</label>
              <input
                v-model.number="form.damaged_fine"
                type="number"
                min="0"
                max="10000000"
                class="form-control"
                required
              />
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label">Denda hilang (Rp)</label>
              <input
                v-model.number="form.lost_fine"
                type="number"
                min="0"
                max="10000000"
                class="form-control"
                required
              />
            </div>

            <div class="col-12 col-md-6">
              <label class="form-label">Jam buka (WIB)</label>
              <input v-model="form.opening_time" type="time" class="form-control" required />
            </div>
            <div class="col-12 col-md-6">
              <label class="form-label">Jam tutup (WIB)</label>
              <input v-model="form.closing_time" type="time" class="form-control" required />
            </div>
          </div>

          <div class="mt-4">
            <button type="submit" class="btn btn-ow-primary px-4" :disabled="saving">
              <span v-if="saving" class="spinner-border spinner-border-sm me-2"></span>
              Simpan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
