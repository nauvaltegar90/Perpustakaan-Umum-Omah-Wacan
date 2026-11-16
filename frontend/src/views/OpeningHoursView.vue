<script setup>
import { ref, onMounted } from 'vue'
import libraryInfoService from '@/services/libraryInfoService'
import { formatHour } from '@/utils/formatDate'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'

const info = ref(null)
const loading = ref(true)
const error = ref('')

const days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']

async function loadInfo() {
  loading.value = true
  error.value = ''
  try {
    const res = await libraryInfoService.get()
    info.value = res.data?.data || null
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

onMounted(loadInfo)
</script>

<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      <div class="ow-card p-4">
        <h1 class="h3 mb-2" style="color: var(--ow-primary)">Jam Buka Layanan</h1>
        <p class="text-ow-muted mb-4">
          Perpustakaan Umum Omah Wacan melayani pengambilan dan pengembalian buku setiap hari (WIB).
        </p>

        <LoadingSpinner v-if="loading" />
        <AlertMessage v-else-if="error" :message="error" retryable @retry="loadInfo" />

        <div v-else-if="info">
          <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Hari</th>
                  <th>Jam Layanan</th>
                  <th>Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="day in days" :key="day">
                  <td class="fw-medium">{{ day }}</td>
                  <td>
                    {{ formatHour(info.opening_time) }}–{{ formatHour(info.closing_time) }} WIB
                  </td>
                  <td>
                    <span class="badge" style="background-color: #e6f4ea; color: #2e7d4f"
                      >Buka</span
                    >
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div
            class="p-3 rounded"
            style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
          >
            <h2 class="h6 mb-2">Aturan Singkat Pemesanan & Peminjaman</h2>
            <ul class="small text-ow-muted mb-0 ps-3">
              <li>
                Pemesanan dilakukan melalui katalog web oleh anggota aktif (maksimal 3 buku aktif).
              </li>
              <li>
                Batas pengambilan buku adalah pukul
                <strong>{{ formatHour(info.closing_time) }} WIB</strong> pada hari ke-2 setelah
                pemesanan.
              </li>
              <li>Masa peminjaman berlaku selama 7 hari sejak buku diserahkan di meja petugas.</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
