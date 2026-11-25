<script setup>
import { ref, onMounted } from 'vue'
import * as dashboardService from '@/services/dashboardService'
import StatCard from '@/components/StatCard.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import { formatDate, formatDateTime } from '@/utils/formatDate'
import { formatRupiah } from '@/utils/formatRupiah'
import { errorText } from '@/utils/labels'

const stats = ref(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    stats.value = await dashboardService.stats()
  } catch (e) {
    error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
onMounted(load)
</script>

<template>
  <div>
    <h1 class="ow-page-title mb-3">Dasbor</h1>
    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <template v-else-if="stats">
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <StatCard
            label="Pesanan menunggu diambil"
            :value="stats.pending_pickup"
            icon="bi-hourglass-split"
            tone="#2F6FB3"
          />
        </div>
        <div class="col-6 col-lg-3">
          <StatCard
            label="Sedang dipinjam"
            :value="stats.borrowed"
            icon="bi-journal-bookmark"
            tone="#2E7D4F"
          />
        </div>
        <div class="col-6 col-lg-3">
          <StatCard
            label="Terlambat"
            :value="stats.late"
            icon="bi-exclamation-triangle"
            tone="#B3392F"
          />
        </div>
        <div class="col-6 col-lg-3">
          <StatCard
            label="Denda belum dibayar"
            :value="formatRupiah(stats.unpaid_fines_total)"
            icon="bi-cash-coin"
            tone="#B07A1A"
          />
        </div>
      </div>
      <div class="row g-3">
        <div class="col-12 col-lg-6">
          <div class="ow-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h2 class="h6 mb-0">Pesanan yang batasnya segera habis</h2>
              <router-link
                :to="{ name: 'panel-loans', query: { status: 'reserved' } }"
                class="small"
                >Lihat semua</router-link
              >
            </div>
            <p v-if="!stats.expiring_soon.length" class="text-muted mb-0">
              Tidak ada pesanan yang segera habis.
            </p>
            <ul v-else class="list-unstyled mb-0">
              <li v-for="l in stats.expiring_soon" :key="l.id" class="py-2 border-bottom">
                <div class="fw-semibold">
                  {{ l.member?.name }}
                  <span class="text-muted small">{{ l.member?.member_number }}</span>
                </div>
                <div class="small text-muted">
                  {{ l.items.map((i) => i.book.title).join(', ') }}
                </div>
                <div class="small">Batas ambil {{ formatDateTime(l.pickup_deadline) }}</div>
              </li>
            </ul>
          </div>
        </div>
        <div class="col-12 col-lg-6">
          <div class="ow-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h2 class="h6 mb-0">Pinjaman terlambat</h2>
              <router-link :to="{ name: 'panel-loans', query: { status: 'late' } }" class="small"
                >Lihat semua</router-link
              >
            </div>
            <p v-if="!stats.late_loans.length" class="text-muted mb-0">
              Tidak ada pinjaman terlambat.
            </p>
            <ul v-else class="list-unstyled mb-0">
              <li v-for="l in stats.late_loans" :key="l.id" class="py-2 border-bottom">
                <div class="fw-semibold">
                  {{ l.member?.name }}
                  <span class="text-muted small">{{ l.member?.member_number }}</span>
                </div>
                <div class="small text-muted">
                  {{ l.items.map((i) => i.book.title).join(', ') }}
                </div>
                <div class="small" style="color: var(--ow-danger)">
                  Jatuh tempo {{ formatDate(l.due_date) }}
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
