<script setup>
import { ref, onMounted } from 'vue'
import * as libraryInfo from '@/services/libraryInfoService'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import { errorText } from '@/utils/labels'

const info = ref(null)
const loading = ref(true)
const error = ref('')
const days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
const hours = (t) => String(t).slice(0, 5).replace(':', '.')

async function load() {
  loading.value = true
  error.value = ''
  try {
    info.value = await libraryInfo.get()
  } catch (e) {
    error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>

<template>
  <div class="mx-auto" style="max-width: 720px">
    <h1 class="ow-page-title mb-3">Jam Buka</h1>
    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <template v-else>
      <table class="table bg-white">
        <thead>
          <tr>
            <th>Hari</th>
            <th>Jam</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="d in days" :key="d">
            <td>{{ d }}</td>
            <td>{{ hours(info.opening_time) }}–{{ hours(info.closing_time) }}</td>
          </tr>
        </tbody>
      </table>
      <div class="ow-card">
        <h2 class="h6">Aturan pemesanan</h2>
        <ul class="mb-0">
          <li>Pesanan harus diambil sebelum batas ambil yang tertera setelah Anda memesan.</li>
          <li>Pesanan yang tidak diambil sampai batas ambil akan kadaluarsa otomatis.</li>
          <li>Pengambilan buku hanya dilayani pada jam buka di atas.</li>
        </ul>
      </div>
    </template>
  </div>
</template>
