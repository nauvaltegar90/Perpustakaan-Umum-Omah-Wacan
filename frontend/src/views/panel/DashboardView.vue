<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import dashboardService from '@/services/dashboardService'
import { formatDate, formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { pickupCountdown } from '@/utils/pickupCountdown'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import StatusBadge from '@/components/StatusBadge.vue'

const auth = useAuthStore()
const router = useRouter()

const stats = ref(null)
const loading = ref(true)
const error = ref('')

async function loadStats() {
  loading.value = true
  error.value = ''
  try {
    const res = await dashboardService.stats()
    stats.value = res.data?.data || null
  } catch (err) {
    error.value = err.response?.data?.message || 'Data statistik gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

function goToLoans(status = '') {
  router.push({ path: '/panel/loans', query: status ? { status } : {} })
}

onMounted(loadStats)
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Dashboard Layanan</h1>
        <p class="text-ow-muted mb-0">
          Ringkasan operasional perpustakaan, pesanan yang perlu diambil, dan pinjaman aktif.
        </p>
      </div>
      <button type="button" class="btn btn-sm btn-outline-secondary" @click="loadStats">
        <i class="bi bi-arrow-clockwise me-1"></i> Perbarui
      </button>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadStats" />

    <div v-else-if="stats">
      <!-- 4 Kartu Statistik Utama -->
      <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-3">
          <div
            class="ow-card p-3 h-100 cursor-pointer"
            style="cursor: pointer"
            @click="goToLoans('reserved')"
          >
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-ow-muted small">Pesanan Menunggu Diambil</span>
              <div
                class="rounded-circle d-flex align-items-center justify-content-center"
                style="width: 38px; height: 38px; background-color: #e6f0fa; color: #2f6fb3"
              >
                <i class="bi bi-bookmark-check fs-5"></i>
              </div>
            </div>
            <div class="h3 mb-1 fw-bold">{{ stats.pending_pickup }}</div>
            <div class="small text-primary">Lihat daftar pesanan &rarr;</div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <div
            class="ow-card p-3 h-100 cursor-pointer"
            style="cursor: pointer"
            @click="goToLoans('borrowed')"
          >
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-ow-muted small">Sedang Dipinjam</span>
              <div
                class="rounded-circle d-flex align-items-center justify-content-center"
                style="width: 38px; height: 38px; background-color: #e6f4ea; color: #2e7d4f"
              >
                <i class="bi bi-journal-text fs-5"></i>
              </div>
            </div>
            <div class="h3 mb-1 fw-bold">{{ stats.borrowed }}</div>
            <div class="small text-success">Lihat pinjaman aktif &rarr;</div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <div
            class="ow-card p-3 h-100 cursor-pointer"
            style="cursor: pointer"
            @click="goToLoans('late')"
          >
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-ow-muted small">Pinjaman Terlambat</span>
              <div
                class="rounded-circle d-flex align-items-center justify-content-center"
                style="width: 38px; height: 38px; background-color: #fbe9e7; color: #b3392f"
              >
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
              </div>
            </div>
            <div class="h3 mb-1 fw-bold" :class="{ 'text-danger': stats.late > 0 }">
              {{ stats.late }}
            </div>
            <div class="small text-danger">Perlu ditindaklanjuti &rarr;</div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <div
            class="ow-card p-3 h-100 cursor-pointer"
            style="cursor: pointer"
            @click="router.push('/panel/fines')"
          >
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="text-ow-muted small">Total Denda Belum Lunas</span>
              <div
                class="rounded-circle d-flex align-items-center justify-content-center"
                style="width: 38px; height: 38px; background-color: #fdf3dc; color: #b07a1a"
              >
                <i class="bi bi-cash-coin fs-5"></i>
              </div>
            </div>
            <div class="h4 mb-1 fw-bold" :class="{ 'text-danger': stats.unpaid_fines_total > 0 }">
              {{ formatRupiah(stats.unpaid_fines_total) }}
            </div>
            <div class="small text-ow-muted">Buka menu denda &rarr;</div>
          </div>
        </div>
      </div>

      <!-- Navigasi Akses Cepat -->
      <div class="ow-card p-3 mb-4">
        <div class="small fw-bold text-ow-muted text-uppercase mb-2">Akses Cepat Layanan</div>
        <div class="d-flex flex-wrap gap-2">
          <router-link to="/panel/loans" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left-right me-1"></i> Transaksi Peminjaman
          </router-link>
          <router-link to="/panel/members" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-person-plus me-1"></i> Daftarkan Anggota
          </router-link>
          <router-link to="/panel/books" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-book me-1"></i> Katalog & Stok Buku
          </router-link>
          <router-link to="/panel/fines" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-receipt me-1"></i> Kelola Denda
          </router-link>
          <router-link
            v-if="auth.isAdmin"
            to="/panel/settings"
            class="btn btn-sm btn-outline-secondary"
          >
            <i class="bi bi-gear me-1"></i> Pengaturan Perpustakaan
          </router-link>
        </div>
      </div>

      <!-- 2 Kolom Daftar: Mendekati Batas Pengambilan & Pinjaman Terlambat -->
      <div class="row g-4">
        <!-- Kolom Kiri: Mendekati Batas Pengambilan -->
        <div class="col-12 col-lg-6">
          <div class="ow-card p-3 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h6 mb-0" style="color: var(--ow-primary)">
                <i class="bi bi-clock-history me-1"></i> Mendekati Batas Pengambilan
              </h2>
              <router-link
                :to="{ path: '/panel/loans', query: { status: 'reserved' } }"
                class="small text-ow-muted"
              >
                Lihat Semua
              </router-link>
            </div>

            <div
              v-if="!stats.expiring_soon || stats.expiring_soon.length === 0"
              class="text-center py-4 text-ow-muted small flex-grow-1 d-flex align-items-center justify-content-center"
            >
              Tidak ada pesanan aktif yang menunggu diambil.
            </div>

            <div v-else class="table-responsive flex-grow-1">
              <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                  <tr>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Batas Ambil</th>
                    <th class="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="loan in stats.expiring_soon" :key="loan.id">
                    <td>
                      <div class="fw-medium">{{ loan.member?.name }}</div>
                      <div class="text-ow-muted">{{ loan.member?.member_number }}</div>
                    </td>
                    <td>
                      <div
                        v-for="item in loan.items"
                        :key="item.id"
                        class="text-truncate"
                        style="max-width: 150px"
                      >
                        {{ item.book?.title }}
                      </div>
                    </td>
                    <td>
                      <div>{{ formatDateTime(loan.pickup_deadline) }}</div>
                      <span class="badge bg-light text-primary border">
                        {{ pickupCountdown(loan.pickup_deadline) }}
                      </span>
                    </td>
                    <td class="text-end">
                      <router-link
                        :to="{
                          path: '/panel/loans',
                          query: { search: loan.member?.member_number },
                        }"
                        class="btn btn-sm btn-outline-primary py-0 px-2"
                      >
                        Buka
                      </router-link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Kolom Kanan: Pinjaman Terlambat -->
        <div class="col-12 col-lg-6">
          <div class="ow-card p-3 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h6 mb-0 text-danger">
                <i class="bi bi-exclamation-circle me-1"></i> Pinjaman Terlambat
              </h2>
              <router-link
                :to="{ path: '/panel/loans', query: { status: 'late' } }"
                class="small text-ow-muted"
              >
                Lihat Semua
              </router-link>
            </div>

            <div
              v-if="!stats.late_loans || stats.late_loans.length === 0"
              class="text-center py-4 text-ow-muted small flex-grow-1 d-flex align-items-center justify-content-center"
            >
              Tidak ada pinjaman yang sedang terlambat.
            </div>

            <div v-else class="table-responsive flex-grow-1">
              <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                  <tr>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="loan in stats.late_loans" :key="loan.id">
                    <td>
                      <div class="fw-medium">{{ loan.member?.name }}</div>
                      <div class="text-ow-muted">{{ loan.member?.member_number }}</div>
                    </td>
                    <td>
                      <div
                        v-for="item in loan.items"
                        :key="item.id"
                        class="text-truncate"
                        style="max-width: 150px"
                      >
                        {{ item.book?.title }}
                      </div>
                    </td>
                    <td class="text-danger fw-medium">
                      {{ formatDate(loan.due_date) }}
                    </td>
                    <td>
                      <StatusBadge type="loan" :value="loan.status" :late="loan.is_late" />
                    </td>
                    <td class="text-end">
                      <router-link
                        :to="{
                          path: '/panel/loans',
                          query: { search: loan.member?.member_number },
                        }"
                        class="btn btn-sm btn-outline-danger py-0 px-2"
                      >
                        Buka
                      </router-link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
