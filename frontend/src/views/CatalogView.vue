<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import bookService from '@/services/bookService'
import categoryService from '@/services/categoryService'
import loanService from '@/services/loanService'
import fineService from '@/services/fineService'
import { useDebounce } from '@/composables/useDebounce'
import { formatDateTime } from '@/utils/formatDate'
import BookCard from '@/components/BookCard.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import QuotaBadge from '@/components/QuotaBadge.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()

const isMemberMode = computed(() => route.path.startsWith('/member') || auth.isMember)

const books = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 12, total: 0 })
const categories = ref([])
const quota = ref(null)
const unpaidFineTotal = ref(0)

const searchInput = ref('')
const debouncedSearch = useDebounce(searchInput, 400)
const selectedCategory = ref(null)
const availableOnly = ref(false)
const currentPage = ref(1)

const loading = ref(true)
const error = ref('')

const selectedBook = ref(null)
const ordering = ref(false)
const orderError = ref('')

async function loadBooks() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: currentPage.value, per_page: 12 }
    if (debouncedSearch.value.trim()) params.search = debouncedSearch.value.trim()
    if (selectedCategory.value) params.category_id = selectedCategory.value
    if (availableOnly.value) params.available = 1

    const res = await bookService.list(params)
    books.value = res.data?.data || []
    if (res.data?.meta) meta.value = res.data.meta
  } catch (err) {
    error.value = err.response?.data?.message || 'Data gagal dimuat. Coba lagi.'
  } finally {
    loading.value = false
  }
}

async function loadCategories() {
  try {
    const res = await categoryService.list()
    categories.value = res.data?.data || []
  } catch {
    // Abaikan
  }
}

async function loadMemberContext() {
  if (!auth.isMember) return
  try {
    const [qRes, fRes] = await Promise.all([loanService.myQuota(), fineService.myFines()])
    quota.value = qRes.data?.data || null
    unpaidFineTotal.value = fRes.data?.total_unpaid || 0
  } catch {
    // Abaikan
  }
}

watch([debouncedSearch, selectedCategory, availableOnly], () => {
  currentPage.value = 1
  loadBooks()
})

function handlePageChange(page) {
  currentPage.value = page
  loadBooks()
}

function handleOrderClick(book) {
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
  selectedBook.value = book
}

async function confirmOrder() {
  if (!selectedBook.value) return
  ordering.value = true
  orderError.value = ''
  try {
    const res = await loanService.place([selectedBook.value.id])
    const deadline = formatDateTime(res.data?.data?.pickup_deadline)
    ui.pushToast('success', `Berhasil. Ambil sebelum ${deadline}.`)
    selectedBook.value = null
    await Promise.all([loadBooks(), loadMemberContext()])
  } catch (err) {
    orderError.value = err.response?.data?.message || 'Gagal memesan buku.'
  } finally {
    ordering.value = false
  }
}

onMounted(() => {
  loadCategories()
  loadBooks()
  loadMemberContext()
})
</script>

<template>
  <div>
    <div
      v-if="auth.isMember && unpaidFineTotal > 0"
      class="alert alert-warning d-flex justify-content-between align-items-center mb-4"
      role="alert"
    >
      <span>
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Lunasi denda di meja petugas untuk bisa memesan lagi.
      </span>
      <router-link to="/member/fines" class="btn btn-sm btn-warning fw-medium"
        >Lihat Denda</router-link
      >
    </div>

    <div
      class="p-4 mb-3 text-white position-relative overflow-hidden"
      style="
        background-color: var(--ow-primary);
        border-radius: 12px;
        border-bottom: 4px solid var(--ow-accent);
      "
    >
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
          <span
            class="badge mb-2 px-3 py-1"
            style="background-color: rgba(255, 255, 255, 0.15); color: #fbf7ee"
          >
            Perpustakaan Umum Omah Wacan
          </span>
          <h1 class="h2 text-white mb-2">Jelajahi Koleksi Buku & Pesan dari Rumah</h1>
          <p class="mb-0" style="color: rgba(255, 255, 255, 0.85); max-width: 620px">
            Temukan beragam buku bacaan, pendidikan, referensi, dan akademik. Periksa ketersediaan
            stok secara langsung sebelum berkunjung ke meja layanan.
          </p>
        </div>
        <QuotaBadge v-if="auth.isMember && quota" :active="quota.active" :max="quota.max" />
      </div>
    </div>

    <div class="ow-card p-3 mb-4">
      <div class="row g-3 align-items-center mb-3">
        <div class="col-12 col-md-8">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0">
              <i class="bi bi-search text-ow-muted"></i>
            </span>
            <input
              v-model="searchInput"
              type="search"
              class="form-control border-start-0 ps-0"
              placeholder="Cari berdasarkan judul buku atau nama penulis..."
            />
          </div>
        </div>
        <div class="col-12 col-md-4 d-flex justify-content-md-end">
          <div class="form-check form-switch">
            <input
              id="availOnly"
              v-model="availableOnly"
              class="form-check-input"
              type="checkbox"
            />
            <label class="form-check-label fw-medium" for="availOnly"
              >Tampilkan yang tersedia saja</label
            >
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="small text-ow-muted me-1">Jenis Buku:</span>
        <button
          type="button"
          class="btn btn-sm rounded-pill px-3"
          :class="selectedCategory === null ? 'btn-ow-primary' : 'btn-outline-secondary'"
          style="min-height: 36px"
          @click="selectedCategory = null"
        >
          Semua Koleksi
        </button>
        <button
          v-for="cat in categories"
          :key="cat.id"
          type="button"
          class="btn btn-sm rounded-pill px-3"
          :class="selectedCategory === cat.id ? 'btn-ow-primary' : 'btn-outline-secondary'"
          style="min-height: 36px"
          @click="selectedCategory = cat.id"
        >
          {{ cat.name }} <span class="opacity-75">({{ cat.books_count }})</span>
        </button>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadBooks" />
    <EmptyState
      v-else-if="books.length === 0"
      message="Buku tidak ditemukan. Coba ubah kata kunci."
    />

    <div v-else>
      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
        <div v-for="book in books" :key="book.id" class="col">
          <BookCard
            :book="book"
            :mode="isMemberMode ? 'member' : 'public'"
            @order="handleOrderClick"
          />
        </div>
      </div>

      <PaginationBar :meta="meta" @change="handlePageChange" />
    </div>

    <ConfirmModal
      :show="Boolean(selectedBook)"
      title="Konfirmasi Pemesanan Buku"
      confirm-text="Pesan"
      :loading="ordering"
      @confirm="confirmOrder"
      @cancel="selectedBook = null"
    >
      <div v-if="selectedBook">
        <div v-if="orderError" class="alert alert-danger py-2 small">{{ orderError }}</div>
        <p class="mb-2">Kamu akan memesan buku berikut:</p>
        <div
          class="p-3 rounded mb-3"
          style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
        >
          <div class="fw-bold">{{ selectedBook.title }}</div>
          <div class="small text-ow-muted">{{ selectedBook.author }}</div>
        </div>
        <p class="small text-ow-muted mb-0">
          <i class="bi bi-info-circle me-1"></i>
          Buku wajib diambil di meja petugas paling lambat pukul 22.00 pada hari ke-2 setelah
          pemesanan.
        </p>
      </div>
    </ConfirmModal>
  </div>
</template>
