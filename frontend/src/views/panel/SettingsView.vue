<script setup>
import { reactive, ref, onMounted } from 'vue'
import * as settingService from '@/services/settingService'
import { useUiStore } from '@/stores/ui'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import { errorText, fieldErrors } from '@/utils/labels'
import { hasErrors } from '@/utils/validate'

const ui = useUiStore()
const form = reactive({
  loan_days: 7,
  pickup_days: 2,
  max_books: 3,
  late_fine_per_day: 1000,
  damaged_fine: 50000,
  lost_fine: 200000,
  opening_time: '07:00',
  closing_time: '22:00',
})
const loading = ref(true)
const loadError = ref('')
const busy = ref(false)
const errs = ref({})

const fields = [
  { key: 'loan_days', label: 'Lama pinjam (hari)', type: 'number' },
  { key: 'pickup_days', label: 'Batas ambil (hari)', type: 'number' },
  { key: 'max_books', label: 'Maksimal buku', type: 'number' },
  { key: 'late_fine_per_day', label: 'Tarif denda terlambat per hari (Rp)', type: 'number' },
  { key: 'damaged_fine', label: 'Denda buku rusak (Rp)', type: 'number' },
  { key: 'lost_fine', label: 'Denda buku hilang (Rp)', type: 'number' },
  { key: 'opening_time', label: 'Jam buka', type: 'time' },
  { key: 'closing_time', label: 'Jam tutup', type: 'time' },
]

async function load() {
  loading.value = true
  loadError.value = ''
  try {
    const s = await settingService.get()
    for (const f of fields)
      form[f.key] = String(s[f.key]).slice(0, f.type === 'time' ? 5 : undefined)
  } catch (e) {
    loadError.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const range = (v, min, max) =>
  Number.isInteger(Number(v)) && v !== '' && Number(v) >= min && Number(v) <= max

async function save() {
  const e = {}
  if (!range(form.loan_days, 1, 60)) e.loan_days = 'Lama pinjam harus 1 sampai 60 hari.'
  if (!range(form.pickup_days, 1, 30)) e.pickup_days = 'Batas ambil harus 1 sampai 30 hari.'
  if (!range(form.max_books, 1, 10)) e.max_books = 'Maksimal buku harus 1 sampai 10.'
  if (!range(form.late_fine_per_day, 0, 100000))
    e.late_fine_per_day = 'Tarif denda harus 0 sampai 100000.'
  if (!range(form.damaged_fine, 0, 10000000)) e.damaged_fine = 'Nilai denda tidak valid.'
  if (!range(form.lost_fine, 0, 10000000)) e.lost_fine = 'Nilai denda tidak valid.'
  if (!form.opening_time) e.opening_time = 'Jam buka wajib diisi.'
  if (!form.closing_time || form.closing_time <= form.opening_time)
    e.closing_time = 'Jam tutup harus lebih besar dari jam buka.'
  errs.value = e
  if (hasErrors(e)) return
  busy.value = true
  try {
    const payload = {}
    for (const f of fields) payload[f.key] = f.type === 'number' ? Number(form[f.key]) : form[f.key]
    await settingService.update(payload)
    ui.pushToast('success', 'Pengaturan berhasil disimpan.')
  } catch (err) {
    errs.value = fieldErrors(err)
    if (!err.handled && !hasErrors(errs.value)) ui.pushToast('error', errorText(err))
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div style="max-width: 640px">
    <h1 class="ow-page-title mb-3">Pengaturan</h1>
    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="loadError" :message="loadError" retry @retry="load" />
    <form v-else class="ow-card" novalidate @submit.prevent="save">
      <div v-for="f in fields" :key="f.key" class="mb-3">
        <label :for="f.key" class="form-label">{{ f.label }}</label>
        <input
          :id="f.key"
          v-model="form[f.key]"
          :type="f.type"
          class="form-control"
          :class="{ 'is-invalid': errs[f.key] }"
        />
        <div class="invalid-feedback">{{ errs[f.key] }}</div>
      </div>
      <p class="small text-muted">
        Perubahan hanya berlaku untuk transaksi baru. Denda yang sudah tercatat tidak ikut berubah.
      </p>
      <button class="btn btn-primary" :disabled="busy">
        <span v-if="busy" class="spinner-border spinner-border-sm"></span>Simpan
      </button>
    </form>
  </div>
</template>
