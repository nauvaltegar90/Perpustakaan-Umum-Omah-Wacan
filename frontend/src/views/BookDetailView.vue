<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import bookService from '@/services/bookService'
import loanService from '@/services/loanService'
import { PRINT_STATUS_LABELS } from '@/utils/labels'
import { formatDateTime } from '@/utils/formatDate'
import BookCover from '@/components/BookCover.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()

const book = ref(null)
const loading = ref(true)
const error = ref('')
const notFound = ref(false)

const showOrderModal = ref(false)
const ordering = ref(false)
const orderError = ref('')

async function loadBook() {
  loading.value = true
  error.value = ''
  notFound.value = false
  try {
    const res = await bookService.get(route.params.id)
    book.value = res.data?.data || null
  } catch (err) {
    if (err.response?.status === 404) {
      notFound.value = true
    } else {
      error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
    }
  } finally {
    loading.value = false
  }
}

function handleOrderClick() {
  if (!auth.isLoggedIn) {
    router.push('/login')
    return
  }
  if (!auth.isMember) {
    ui.pushToast(
      'danger',
      'Petugas atau admin yang ingin memesan harus memakai akun anggota sendiri.',
    )
    return
  }
  orderError.value = ''
  showOrderModal.value = true
}

async function confirmOrder() {
  ordering.value = true
  orderError.value = ''
  try {
    const res = await loanService.place([book.value.id])
    const deadline = formatDateTime(res.data?.data?.pickup_deadline)
    ui.pushToast('success', `Berhasil. Ambil sebelum ${deadline}.`)
    showOrderModal.value = false
    await loadBook()
  } catch (err) {
    orderError.value = err.response?.data?.message || 'Gagal memesan buku.'
  } finally {
    ordering.value = false
  }
}

onMounted(loadBook)
</script>

<template>
  <div>
    <div class="mb-3">
      <router-link
        :to="auth.isMember ? '/member/catalog' : '/'"
        class="btn btn-sm btn-outline-secondary"
      >
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog
      </router-link>
    </div>

    <LoadingSpinner v-if="loading" />
    <div v-else-if="notFound" class="ow-card p-5 text-center">
      <h1 class="h4 mb-2">Buku Tidak Ditemukan</h1>
      <p class="text-ow-muted mb-3">Buku yang kamu cari tidak tersedia di katalog.</p>
      <router-link to="/" class="btn btn-ow-primary">Kembali ke Katalog</router-link>
    </div>
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadBook" />

    <div v-else-if="book" class="ow-card p-4">
      <div class="row g-4">
        <div class="col-12 col-md-4 col-lg-3">
          <BookCover :book="book" large />
        </div>
        <div class="col-12 col-md-8 col-lg-9">
          <div class="mb-2">
            <span class="badge bg-light text-dark border">{{ book.category?.name }}</span>
            <span
              class="badge ms-2"
              :style="
                book.print_status === 'out_of_print'
                  ? { backgroundColor: '#EEEDE8', color: '#6B6B66' }
                  : { backgroundColor: '#E6F4EA', color: '#2E7D4F' }
              "
            >
              {{ PRINT_STATUS_LABELS[book.print_status] || book.print_status }}
            </span>
          </div>

          <h1 class="h3 mb-1">{{ book.title }}</h1>
          <p class="text-ow-muted fs-5 mb-3">{{ book.author }}</p>

          <div class="row g-2 small mb-4">
            <div class="col-6 col-sm-4">
              <span class="text-ow-muted d-block">Penerbit</span>
              <span class="fw-medium">{{ book.publisher || '-' }}</span>
            </div>
            <div class="col-6 col-sm-4">
              <span class="text-ow-muted d-block">Tahun Terbit</span>
              <span class="fw-medium">{{ book.published_year || '-' }}</span>
            </div>
            <div class="col-6 col-sm-4">
              <span class="text-ow-muted d-block">ISBN</span>
              <span class="fw-medium">{{ book.isbn || '-' }}</span>
            </div>
            <div class="col-6 col-sm-4">
              <span class="text-ow-muted d-block">Lokasi Rak</span>
              <span class="fw-medium">{{ book.shelf_location || '-' }}</span>
            </div>
            <div class="col-6 col-sm-4">
              <span class="text-ow-muted d-block">Ketersediaan Stok</span>
              <span class="fw-medium"
                >{{ book.available_copies }} dari {{ book.total_copies }} eksemplar</span
              >
            </div>
          </div>

          <div v-if="book.description" class="mb-4">
            <h2 class="h6">Deskripsi</h2>
            <p class="text-ow-muted mb-0" style="white-space: pre-line">{{ book.description }}</p>
          </div>

          <button
            type="button"
            class="btn btn-ow-primary px-4"
            :disabled="book.available_copies <= 0"
            @click="handleOrderClick"
          >
            {{ book.available_copies > 0 ? 'Pesan Buku Ini' : 'Stok Habis' }}
          </button>
        </div>
      </div>
    </div>

    <ConfirmModal
      :show="showOrderModal"
      title="Konfirmasi Pemesanan Buku"
      confirm-text="Pesan"
      :loading="ordering"
      @confirm="confirmOrder"
      @cancel="showOrderModal = false"
    >
      <div v-if="book">
        <div v-if="orderError" class="alert alert-danger py-2 small">{{ orderError }}</div>
        <p class="mb-2">
          Kamu akan memesan buku <strong>{{ book.title }}</strong
          >?
        </p>
        <p class="small text-ow-muted mb-0">
          Buku wajib diambil di meja petugas paling lambat pukul 22.00 pada hari ke-2 setelah
          pemesanan.
        </p>
      </div>
    </ConfirmModal>
  </div>
</template>
