<script setup>
import { ref, watch, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import bookService from '@/services/bookService'
import categoryService from '@/services/categoryService'
import { useDebounce } from '@/composables/useDebounce'
import StatusBadge from '@/components/StatusBadge.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'

const auth = useAuthStore()
const ui = useUiStore()

const books = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const categories = ref([])
const loading = ref(true)
const error = ref('')

const searchInput = ref('')
const debouncedSearch = useDebounce(searchInput, 400)
const selectedCategory = ref('')
const selectedPrintStatus = ref('')
const currentPage = ref(1)

const showBookModal = ref(false)
const editingBook = ref(null)
const savingBook = ref(false)
const bookErrors = ref({})
const bookErrorMsg = ref('')
const bookForm = ref({
  category_id: '',
  title: '',
  author: '',
  publisher: '',
  published_year: '',
  isbn: '',
  shelf_location: '',
  description: '',
  print_status: 'in_print',
  total_copies: 1,
})

const similarBook = ref(null)
const bookToDelete = ref(null)
const deletingBook = ref(false)

const showCategoryModal = ref(false)
const newCategoryName = ref('')
const editingCategory = ref(null)
const categoryLoading = ref(false)

async function loadBooks() {
  loading.value = true
  error.value = ''
  try {
    const params = { page: currentPage.value, per_page: 10 }
    if (debouncedSearch.value.trim()) params.search = debouncedSearch.value.trim()
    if (selectedCategory.value) params.category_id = selectedCategory.value
    if (selectedPrintStatus.value) params.print_status = selectedPrintStatus.value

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

watch([debouncedSearch, selectedCategory, selectedPrintStatus], () => {
  currentPage.value = 1
  loadBooks()
})

function openCreateBook() {
  editingBook.value = null
  bookErrors.value = {}
  bookErrorMsg.value = ''
  bookForm.value = {
    category_id: categories.value[0]?.id || '',
    title: '',
    author: '',
    publisher: '',
    published_year: '',
    isbn: '',
    shelf_location: '',
    description: '',
    print_status: 'in_print',
    total_copies: 1,
  }
  showBookModal.value = true
}

function openEditBook(book) {
  editingBook.value = book
  bookErrors.value = {}
  bookErrorMsg.value = ''
  bookForm.value = {
    category_id: book.category?.id || '',
    title: book.title,
    author: book.author,
    publisher: book.publisher || '',
    published_year: book.published_year || '',
    isbn: book.isbn || '',
    shelf_location: book.shelf_location || '',
    description: book.description || '',
    print_status: book.print_status || 'in_print',
    total_copies: book.total_copies,
  }
  showBookModal.value = true
}

function buildBookPayload() {
  return {
    category_id: Number(bookForm.value.category_id),
    title: bookForm.value.title.trim(),
    author: bookForm.value.author.trim(),
    publisher: bookForm.value.publisher.trim() || null,
    published_year: bookForm.value.published_year ? Number(bookForm.value.published_year) : null,
    isbn: bookForm.value.isbn.trim() || null,
    shelf_location: bookForm.value.shelf_location.trim() || null,
    description: bookForm.value.description.trim() || null,
    print_status: bookForm.value.print_status,
    total_copies: Number(bookForm.value.total_copies),
  }
}

async function submitBook(forceConfirm = false) {
  savingBook.value = true
  bookErrors.value = {}
  bookErrorMsg.value = ''
  const payload = buildBookPayload()

  try {
    if (editingBook.value) {
      await bookService.update(editingBook.value.id, payload)
    } else {
      await bookService.create(payload, forceConfirm)
    }
    ui.pushToast('success', 'Perubahan disimpan.')
    showBookModal.value = false
    similarBook.value = null
    await Promise.all([loadBooks(), loadCategories()])
  } catch (err) {
    const resData = err.response?.data || {}
    if (err.response?.status === 409 && resData.code === 'SIMILAR_BOOK') {
      similarBook.value = resData.similar
    } else {
      bookErrorMsg.value = resData.message || 'Gagal menyimpan data buku.'
      bookErrors.value = resData.errors || {}
    }
  } finally {
    savingBook.value = false
  }
}

async function addStockToSimilar() {
  if (!similarBook.value) return
  savingBook.value = true
  try {
    const addedCopies = Number(bookForm.value.total_copies) || 1
    const existing = await bookService.get(similarBook.value.id)
    const b = existing.data.data
    await bookService.update(b.id, {
      category_id: b.category.id,
      title: b.title,
      author: b.author,
      publisher: b.publisher,
      published_year: b.published_year,
      isbn: b.isbn,
      shelf_location: b.shelf_location,
      description: b.description,
      print_status: b.print_status,
      total_copies: Number(b.total_copies) + addedCopies,
    })
    ui.pushToast('success', 'Perubahan disimpan.')
    similarBook.value = null
    showBookModal.value = false
    await loadBooks()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal menambah stok.')
  } finally {
    savingBook.value = false
  }
}

async function confirmDeleteBook() {
  deletingBook.value = true
  try {
    await bookService.remove(bookToDelete.value.id)
    ui.pushToast('success', 'Perubahan disimpan.')
    bookToDelete.value = null
    await Promise.all([loadBooks(), loadCategories()])
  } catch (err) {
    ui.pushToast(
      'danger',
      err.response?.data?.message || 'Buku tidak dapat dihapus karena masih digunakan.',
    )
    bookToDelete.value = null
  } finally {
    deletingBook.value = false
  }
}

function startEditCategory(cat) {
  editingCategory.value = cat.id
  cat.editName = cat.name
}

async function addCategory() {
  if (!newCategoryName.value.trim()) return
  categoryLoading.value = true
  try {
    await categoryService.create({ name: newCategoryName.value.trim() })
    newCategoryName.value = ''
    ui.pushToast('success', 'Perubahan disimpan.')
    await loadCategories()
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal menambah jenis buku.')
  } finally {
    categoryLoading.value = false
  }
}

async function saveCategoryEdit(cat) {
  if (!cat.editName?.trim()) return
  categoryLoading.value = true
  try {
    await categoryService.update(cat.id, { name: cat.editName.trim() })
    editingCategory.value = null
    ui.pushToast('success', 'Perubahan disimpan.')
    await Promise.all([loadCategories(), loadBooks()])
  } catch (err) {
    ui.pushToast('danger', err.response?.data?.message || 'Gagal mengubah jenis buku.')
  } finally {
    categoryLoading.value = false
  }
}

async function removeCategory(cat) {
  categoryLoading.value = true
  try {
    await categoryService.remove(cat.id)
    ui.pushToast('success', 'Perubahan disimpan.')
    await loadCategories()
  } catch (err) {
    ui.pushToast(
      'danger',
      err.response?.data?.message || 'Data tidak dapat dihapus karena masih digunakan.',
    )
  } finally {
    categoryLoading.value = false
  }
}

onMounted(() => {
  loadCategories()
  loadBooks()
})
</script>

<template>
  <div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div>
        <h1 class="h3 mb-1" style="color: var(--ow-primary)">Kelola Koleksi Buku</h1>
        <p class="text-ow-muted mb-0">
          Tambah judul baru, perbarui jumlah eksemplar, dan atur informasi rak.
        </p>
      </div>
      <div class="d-flex gap-2">
        <button
          v-if="auth.isAdmin"
          type="button"
          class="btn btn-outline-secondary"
          @click="showCategoryModal = true"
        >
          Kelola jenis
        </button>
        <button type="button" class="btn btn-ow-primary px-3" @click="openCreateBook">
          + Tambah Buku
        </button>
      </div>
    </div>

    <div class="ow-card p-3 mb-4">
      <div class="row g-2">
        <div class="col-12 col-md-5">
          <input
            v-model="searchInput"
            type="search"
            class="form-control form-control-sm"
            placeholder="Cari judul atau penulis..."
          />
        </div>
        <div class="col-6 col-md-4">
          <select v-model="selectedCategory" class="form-select form-select-sm">
            <option value="">Semua Jenis Buku</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <select v-model="selectedPrintStatus" class="form-select form-select-sm">
            <option value="">Semua Status Terbit</option>
            <option value="in_print">Masih diterbitkan</option>
            <option value="out_of_print">Tidak diterbitkan lagi</option>
          </select>
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retryable @retry="loadBooks" />
    <EmptyState v-else-if="books.length === 0" message="Belum ada data buku." />

    <div v-else class="ow-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Judul & Penulis</th>
              <th>Jenis</th>
              <th>Penerbit / Tahun</th>
              <th>Status Terbit</th>
              <th>Stok</th>
              <th>Rak</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="b in books" :key="b.id">
              <td>
                <div class="fw-bold">{{ b.title }}</div>
                <div class="text-ow-muted">{{ b.author }}</div>
              </td>
              <td>{{ b.category?.name }}</td>
              <td>
                {{ b.publisher || '-' }}
                <span v-if="b.published_year">({{ b.published_year }})</span>
              </td>
              <td><StatusBadge type="print" :value="b.print_status" /></td>
              <td class="fw-medium">{{ b.available_copies }} / {{ b.total_copies }}</td>
              <td>{{ b.shelf_location || '-' }}</td>
              <td class="text-end text-nowrap">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary me-1"
                  @click="openEditBook(b)"
                >
                  Ubah
                </button>
                <button
                  v-if="auth.isAdmin"
                  type="button"
                  class="btn btn-sm btn-outline-danger"
                  @click="bookToDelete = b"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="p-3 border-top border-ow">
        <PaginationBar
          :meta="meta"
          @change="
            (p) => {
              currentPage = p
              loadBooks()
            }
          "
        />
      </div>
    </div>

    <FormModal
      :show="showBookModal"
      :title="editingBook ? 'Ubah Data Buku' : 'Tambah Buku Baru'"
      size="modal-lg"
      :loading="savingBook"
      @submit="submitBook(false)"
      @close="showBookModal = false"
    >
      <div v-if="bookErrorMsg" class="alert alert-danger py-2 small">{{ bookErrorMsg }}</div>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="form-label">Jenis Buku *</label>
          <select v-model="bookForm.category_id" class="form-select" required>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label">Status Penerbitan *</label>
          <select v-model="bookForm.print_status" class="form-select" required>
            <option value="in_print">Masih diterbitkan</option>
            <option value="out_of_print">Tidak diterbitkan lagi</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Judul Buku *</label>
          <input v-model="bookForm.title" type="text" class="form-control" required />
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label">Penulis *</label>
          <input v-model="bookForm.author" type="text" class="form-control" required />
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label">Jumlah Eksemplar *</label>
          <input
            v-model.number="bookForm.total_copies"
            type="number"
            min="0"
            max="9999"
            class="form-control"
            required
          />
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label">Penerbit</label>
          <input v-model="bookForm.publisher" type="text" class="form-control" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">Tahun Terbit</label>
          <input
            v-model="bookForm.published_year"
            type="number"
            min="1000"
            max="2100"
            class="form-control"
          />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label">Lokasi Rak</label>
          <input
            v-model="bookForm.shelf_location"
            type="text"
            class="form-control"
            placeholder="Rak A-3"
          />
        </div>
        <div class="col-12">
          <label class="form-label">ISBN</label>
          <input
            v-model="bookForm.isbn"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': bookErrors.isbn }"
          />
          <div v-if="bookErrors.isbn" class="invalid-feedback">{{ bookErrors.isbn }}</div>
        </div>
        <div class="col-12">
          <label class="form-label">Deskripsi</label>
          <textarea v-model="bookForm.description" class="form-control" rows="2"></textarea>
        </div>
      </div>
    </FormModal>

    <div
      v-if="similarBook"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.6); z-index: 1060"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px">
          <div class="modal-header border-ow">
            <h5 class="modal-title">Buku Serupa Ditemukan</h5>
            <button type="button" class="btn-close" @click="similarBook = null"></button>
          </div>
          <div class="modal-body">
            <p class="small">
              Buku dengan judul, penulis, penerbit, dan tahun terbit yang sama sudah terdaftar:
            </p>
            <div
              class="p-3 rounded small mb-3"
              style="background-color: var(--ow-bg); border: 1px solid var(--ow-border)"
            >
              <div class="fw-bold">{{ similarBook.title }}</div>
              <div>Penulis: {{ similarBook.author }}</div>
              <div>
                Stok saat ini: {{ similarBook.available_copies }} tersedia /
                {{ similarBook.total_copies }} total
              </div>
            </div>
            <p class="small text-ow-muted mb-0">
              Pilih apakah ingin menambahkan stok pada buku yang sudah ada atau tetap membuat baris
              judul baru.
            </p>
          </div>
          <div class="modal-footer border-ow">
            <button type="button" class="btn btn-outline-secondary" @click="similarBook = null">
              Batal
            </button>
            <button
              type="button"
              class="btn btn-outline-primary"
              :disabled="savingBook"
              @click="submitBook(true)"
            >
              Tetap buat baru
            </button>
            <button
              type="button"
              class="btn btn-ow-primary"
              :disabled="savingBook"
              @click="addStockToSimilar"
            >
              Tambah stok (+{{ bookForm.total_copies }})
            </button>
          </div>
        </div>
      </div>
    </div>

    <ConfirmModal
      :show="Boolean(bookToDelete)"
      title="Hapus Buku"
      :message="`Yakin ingin menghapus buku '${bookToDelete?.title}'?`"
      confirm-text="Hapus"
      danger
      :loading="deletingBook"
      @confirm="confirmDeleteBook"
      @cancel="bookToDelete = null"
    />

    <div
      v-if="showCategoryModal"
      class="modal fade show d-block"
      tabindex="-1"
      style="background-color: rgba(0, 0, 0, 0.5)"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px">
          <div class="modal-header border-ow">
            <h5 class="modal-title">Kelola Jenis Buku</h5>
            <button type="button" class="btn-close" @click="showCategoryModal = false"></button>
          </div>
          <div class="modal-body">
            <form class="d-flex gap-2 mb-3" @submit.prevent="addCategory">
              <input
                v-model="newCategoryName"
                type="text"
                class="form-control form-control-sm"
                placeholder="Nama jenis baru..."
                required
              />
              <button
                type="submit"
                class="btn btn-ow-primary btn-sm text-nowrap"
                :disabled="categoryLoading"
              >
                Tambah
              </button>
            </form>

            <ul class="list-group list-group-flush small">
              <li
                v-for="cat in categories"
                :key="cat.id"
                class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2"
              >
                <template v-if="editingCategory === cat.id">
                  <input v-model="cat.editName" type="text" class="form-control form-control-sm" />
                  <button
                    type="button"
                    class="btn btn-sm btn-success"
                    @click="saveCategoryEdit(cat)"
                  >
                    Simpan
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    @click="editingCategory = null"
                  >
                    Batal
                  </button>
                </template>
                <template v-else>
                  <span>
                    <strong>{{ cat.name }}</strong>
                    <span class="text-ow-muted ms-1">({{ cat.books_count }} buku)</span>
                  </span>
                  <div class="text-nowrap">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-secondary me-1"
                      @click="startEditCategory(cat)"
                    >
                      Ubah
                    </button>
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-danger"
                      :disabled="cat.books_count > 0"
                      @click="removeCategory(cat)"
                    >
                      Hapus
                    </button>
                  </div>
                </template>
              </li>
            </ul>
          </div>
          <div class="modal-footer border-ow">
            <button
              type="button"
              class="btn btn-outline-secondary"
              @click="showCategoryModal = false"
            >
              Batal
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
