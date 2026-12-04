<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue'
import * as bookService from '@/services/bookService'
import * as categoryService from '@/services/categoryService'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useDebounce } from '@/composables/useDebounce'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import SearchFilterBar from '@/components/SearchFilterBar.vue'
import FormModal from '@/components/FormModal.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import BookCover from '@/components/BookCover.vue'
import CoverField from '@/components/CoverField.vue'
import { errorText, fieldErrors } from '@/utils/labels'
import { hasErrors } from '@/utils/validate'

const auth = useAuthStore()
const ui = useUiStore()
const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '', category_id: '', print_status: '' })
watch(debounced, (v) => (filters.search = v))
const { items, meta, loading, error, page, load } = usePaginatedList(bookService.list, filters, 10)

const categories = ref([])
async function loadCategories() {
  try {
    categories.value = await categoryService.list()
  } catch {
    categories.value = []
  }
}
onMounted(loadCategories)

const lede = computed(() => {
  const total = meta.value?.total ?? 0
  const searching = search.value || filters.category_id || filters.print_status
  if (searching) return `${total} judul cocok dengan pencarian.`
  return auth.isAdmin
    ? `${total} judul di katalog. Tambah buku, ubah data dan sampul, atau kelola jenis buku.`
    : `${total} judul di katalog. Tambah buku baru atau ubah data dan stoknya.`
})

const blank = () => ({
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
const showForm = ref(false)
const editing = ref(null)
const form = reactive(blank())
const errs = ref({})
const formError = ref('')
const busy = ref(false)
const similar = ref(null)

// Sampul (khusus admin): dikirim setelah data buku tersimpan.
const coverFile = ref(null)
const coverRemoved = ref(false)
const coverError = ref('')

function openForm(row) {
  coverFile.value = null
  coverRemoved.value = false
  coverError.value = ''
  editing.value = row
  Object.assign(
    form,
    blank(),
    row && {
      category_id: row.category?.id ?? '',
      title: row.title,
      author: row.author,
      publisher: row.publisher ?? '',
      published_year: row.published_year ?? '',
      isbn: row.isbn ?? '',
      shelf_location: row.shelf_location ?? '',
      description: row.description ?? '',
      print_status: row.print_status,
      total_copies: row.total_copies,
    },
  )
  errs.value = {}
  formError.value = ''
  similar.value = null
  showForm.value = true
}

function payload(confirm) {
  const p = {
    category_id: form.category_id,
    title: form.title.trim(),
    author: form.author.trim(),
    publisher: form.publisher.trim() || null,
    published_year: form.published_year === '' ? null : Number(form.published_year),
    isbn: form.isbn.trim() || null,
    shelf_location: form.shelf_location.trim() || null,
    description: form.description.trim() || null,
    print_status: form.print_status,
    total_copies: Number(form.total_copies),
  }
  if (confirm) p.confirm = true
  return p
}

function validate() {
  const e = {}
  const year = new Date().getFullYear()
  if (!form.category_id) e.category_id = 'Jenis buku wajib dipilih.'
  if (!form.title.trim()) e.title = 'Judul wajib diisi.'
  if (!form.author.trim()) e.author = 'Penulis wajib diisi.'
  if (
    form.published_year !== '' &&
    !(
      Number.isInteger(Number(form.published_year)) &&
      form.published_year >= 1000 &&
      form.published_year <= year
    )
  )
    e.published_year = 'Tahun terbit tidak valid.'
  if (
    !Number.isInteger(Number(form.total_copies)) ||
    form.total_copies === '' ||
    form.total_copies < 0 ||
    form.total_copies > 9999
  )
    e.total_copies = 'Jumlah eksemplar harus berupa angka 0 sampai 9999.'
  errs.value = e
  return !hasErrors(e)
}

async function applyCover(book) {
  if (!auth.isAdmin) return
  if (coverFile.value) await bookService.uploadCover(book.id, coverFile.value)
  else if (coverRemoved.value && book.cover_url) await bookService.removeCover(book.id)
}

async function save(confirm = false) {
  if (!validate() || coverError.value) return
  busy.value = true
  formError.value = ''
  const isEdit = !!editing.value
  let saved
  try {
    saved = isEdit
      ? await bookService.update(editing.value.id, payload())
      : await bookService.create(payload(confirm))
    similar.value = null
  } catch (err) {
    if (err.response?.status === 409 && err.response.data?.code === 'SIMILAR_BOOK') {
      similar.value = { message: err.response.data.message, book: err.response.data.similar }
    } else {
      errs.value = fieldErrors(err)
      if (!err.handled && !hasErrors(errs.value)) formError.value = errorText(err)
    }
    busy.value = false
    return
  }

  try {
    await applyCover(saved)
  } catch (err) {
    // Data buku sudah tersimpan. Form beralih ke mode ubah agar "Simpan" berikutnya
    // tidak membuat buku yang sama dua kali.
    editing.value = saved
    coverError.value = fieldErrors(err).cover || (err.handled ? '' : errorText(err))
    formError.value = 'Data buku tersimpan, tetapi sampul belum terunggah. Periksa gambar lalu simpan lagi.'
    busy.value = false
    await load()
    return
  }

  ui.pushToast('success', isEdit ? 'Buku berhasil diperbarui.' : 'Buku berhasil ditambahkan.')
  showForm.value = false
  busy.value = false
  await Promise.all([load(), loadCategories()])
}

async function addStock() {
  busy.value = true
  const s = similar.value.book
  try {
    await bookService.update(s.id, { total_copies: s.total_copies + Number(form.total_copies) })
    ui.pushToast('success', 'Stok buku yang sudah ada ditambah.')
    similar.value = null
    showForm.value = false
    await load()
  } catch (err) {
    similar.value = null
    if (!err.handled) formError.value = errorText(err)
  } finally {
    busy.value = false
  }
}

const delTarget = ref(null)
async function doDelete() {
  busy.value = true
  try {
    await bookService.remove(delTarget.value.id)
    ui.pushToast('success', 'Buku dihapus.')
    delTarget.value = null
    await load()
  } catch (err) {
    if (!err.handled) ui.pushToast('error', errorText(err))
    delTarget.value = null
  } finally {
    busy.value = false
  }
}

// kelola jenis (admin)
const showCats = ref(false)
const newCat = ref('')
const catEditId = ref(null)
const catEditName = ref('')
const catError = ref('')
const catDel = ref(null)
function openCats() {
  showCats.value = true
  catError.value = ''
}
function startCatEdit(c) {
  catEditId.value = c.id
  catEditName.value = c.name
}

async function addCat() {
  catError.value = ''
  if (!newCat.value.trim()) return (catError.value = 'Nama jenis wajib diisi.')
  busy.value = true
  try {
    await categoryService.create(newCat.value.trim())
    newCat.value = ''
    ui.pushToast('success', 'Jenis buku ditambahkan.')
    await loadCategories()
  } catch (e) {
    catError.value = fieldErrors(e).name || (e.handled ? '' : errorText(e))
  } finally {
    busy.value = false
  }
}
async function saveCat(c) {
  catError.value = ''
  if (!catEditName.value.trim()) return (catError.value = 'Nama jenis wajib diisi.')
  busy.value = true
  try {
    await categoryService.update(c.id, catEditName.value.trim())
    catEditId.value = null
    ui.pushToast('success', 'Jenis buku diperbarui.')
    await Promise.all([loadCategories(), load()])
  } catch (e) {
    catError.value = fieldErrors(e).name || (e.handled ? '' : errorText(e))
  } finally {
    busy.value = false
  }
}
async function doDelCat() {
  busy.value = true
  catError.value = ''
  try {
    await categoryService.remove(catDel.value.id)
    ui.pushToast('success', 'Jenis buku dihapus.')
    await loadCategories()
  } catch (e) {
    catError.value = e.handled ? '' : errorText(e)
  } finally {
    catDel.value = null
    busy.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader title="Buku" card :crumbs="[{ label: 'Panel', to: '/panel/dashboard' }, { label: 'Buku' }]">
      <template #lede>{{ lede }}</template>
      <template #actions>
        <button v-if="auth.isAdmin" class="btn btn-outline-primary" @click="openCats">
          Kelola jenis
        </button>
        <button class="btn btn-primary" @click="openForm(null)">
          <i class="bi bi-plus-lg" aria-hidden="true"></i>Tambah buku
        </button>
      </template>
    </PageHeader>
    <SearchFilterBar v-model="search" placeholder="Cari judul atau penulis">
      <select v-model="filters.category_id" class="form-select w-auto" aria-label="Jenis buku">
        <option value="">Semua jenis</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <select
        v-model="filters.print_status"
        class="form-select w-auto"
        aria-label="Status penerbitan"
      >
        <option value="">Semua penerbitan</option>
        <option value="in_print">Masih diterbitkan</option>
        <option value="out_of_print">Tidak diterbitkan lagi</option>
      </select>
    </SearchFilterBar>

    <LoadingSpinner v-if="loading && !items.length" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <p v-else-if="!items.length" class="ow-empty">
      {{ search || filters.category_id || filters.print_status ? 'Tidak ada buku yang cocok dengan pencarian.' : 'Belum ada buku. Tambahkan buku pertama.' }}
    </p>
    <div v-else class="ow-brows" :class="{ 'is-loading': loading }">
      <article v-for="row in items" :key="row.id" class="ow-brow">
        <span class="ow-brow__cover">
          <BookCover
            :title="row.title"
            :author="row.author"
            :category-id="row.category?.id"
            :src="row.cover_url"
          />
        </span>
        <div class="ow-brow__main">
          <span class="ow-brow__title">{{ row.title }}</span>
          <span class="ow-brow__meta">{{ row.author }}</span>
          <span class="ow-brow__meta">
            {{ [row.publisher, row.published_year].filter(Boolean).join(', ') || 'Penerbit belum diisi' }}
          </span>
        </div>
        <div class="ow-brow__place">
          <span>{{ (row.category?.name ?? '').replace(/^Buku\s+/i, '') }}</span>
          <span class="ow-brow__meta">
            <i class="bi bi-bookshelf" aria-hidden="true"></i>
            {{ row.shelf_location || 'Rak belum diisi' }}
          </span>
          <StatusBadge v-if="row.print_status === 'out_of_print'" type="print" :value="row.print_status" />
        </div>
        <div class="ow-brow__stock" :class="{ 'is-out': row.available_copies <= 0 }">
          <span class="ow-brow__num">{{ row.available_copies }}<small> / {{ row.total_copies }}</small></span>
          <span class="ow-brow__meta">{{ row.available_copies > 0 ? 'tersedia' : 'dipinjam semua' }}</span>
        </div>
        <div class="ow-brow__actions">
          <button class="btn btn-sm btn-outline-primary" @click="openForm(row)">Ubah</button>
          <button v-if="auth.isAdmin" class="btn btn-sm btn-outline-danger" @click="delTarget = row">
            Hapus
          </button>
        </div>
      </article>
    </div>
    <PaginationBar :meta="meta" @change="page = $event" />

    <FormModal
      :show="showForm"
      :title="editing ? 'Ubah Buku' : 'Tambah Buku'"
      size="lg"
      :busy="busy"
      :error="formError"
      @submit="save()"
      @cancel="showForm = false"
    >
      <div class="row g-3">
        <div v-if="auth.isAdmin" class="col-12">
          <CoverField
            v-model:file="coverFile"
            v-model:removed="coverRemoved"
            v-model:error="coverError"
            :current-url="editing?.cover_url ?? null"
            :title="form.title"
            :author="form.author"
            :category-id="form.category_id || null"
          />
        </div>
        <div class="col-md-6">
          <label for="bcat" class="form-label">Jenis</label>
          <select
            id="bcat"
            v-model="form.category_id"
            class="form-select"
            :class="{ 'is-invalid': errs.category_id }"
          >
            <option value="">Pilih jenis</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
          <div class="invalid-feedback">{{ errs.category_id }}</div>
        </div>
        <div class="col-md-6">
          <label for="bprint" class="form-label">Status penerbitan</label>
          <select
            id="bprint"
            v-model="form.print_status"
            class="form-select"
            :class="{ 'is-invalid': errs.print_status }"
          >
            <option value="in_print">Masih diterbitkan</option>
            <option value="out_of_print">Tidak diterbitkan lagi</option>
          </select>
          <div class="invalid-feedback">{{ errs.print_status }}</div>
        </div>
        <div class="col-md-6">
          <label for="btitle" class="form-label">Judul</label>
          <input
            id="btitle"
            v-model="form.title"
            class="form-control"
            :class="{ 'is-invalid': errs.title }"
          />
          <div class="invalid-feedback">{{ errs.title }}</div>
        </div>
        <div class="col-md-6">
          <label for="bauthor" class="form-label">Penulis</label>
          <input
            id="bauthor"
            v-model="form.author"
            class="form-control"
            :class="{ 'is-invalid': errs.author }"
          />
          <div class="invalid-feedback">{{ errs.author }}</div>
        </div>
        <div class="col-md-6">
          <label for="bpub" class="form-label"
            >Penerbit <span class="text-muted">(opsional)</span></label
          >
          <input
            id="bpub"
            v-model="form.publisher"
            class="form-control"
            :class="{ 'is-invalid': errs.publisher }"
          />
          <div class="invalid-feedback">{{ errs.publisher }}</div>
        </div>
        <div class="col-md-3 col-6">
          <label for="byear" class="form-label">Tahun terbit</label>
          <input
            id="byear"
            v-model="form.published_year"
            type="number"
            class="form-control"
            :class="{ 'is-invalid': errs.published_year }"
          />
          <div class="invalid-feedback">{{ errs.published_year }}</div>
        </div>
        <div class="col-md-3 col-6">
          <label for="bcopies" class="form-label">Jumlah eksemplar</label>
          <input
            id="bcopies"
            v-model="form.total_copies"
            type="number"
            min="0"
            class="form-control"
            :class="{ 'is-invalid': errs.total_copies }"
          />
          <div class="invalid-feedback">{{ errs.total_copies }}</div>
        </div>
        <div class="col-md-6">
          <label for="bisbn" class="form-label"
            >ISBN <span class="text-muted">(opsional)</span></label
          >
          <input
            id="bisbn"
            v-model="form.isbn"
            class="form-control"
            :class="{ 'is-invalid': errs.isbn }"
          />
          <div class="invalid-feedback">{{ errs.isbn }}</div>
        </div>
        <div class="col-md-6">
          <label for="bshelf" class="form-label"
            >Lokasi rak <span class="text-muted">(opsional)</span></label
          >
          <input
            id="bshelf"
            v-model="form.shelf_location"
            class="form-control"
            :class="{ 'is-invalid': errs.shelf_location }"
          />
          <div class="invalid-feedback">{{ errs.shelf_location }}</div>
        </div>
        <div class="col-12">
          <label for="bdesc" class="form-label"
            >Deskripsi <span class="text-muted">(opsional)</span></label
          >
          <textarea id="bdesc" v-model="form.description" rows="3" class="form-control"></textarea>
        </div>
      </div>
    </FormModal>

    <!-- Dialog buku ganda (SIMILAR_BOOK) -->
    <div v-if="similar">
      <div class="modal-backdrop fade show" style="z-index: 1060"></div>
      <div class="modal fade show d-block" style="z-index: 1070" role="dialog" aria-modal="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Buku ini sudah ada</h5></div>
            <div class="modal-body">
              <p>{{ similar.message }}</p>
              <div class="ow-card small">
                <strong>{{ similar.book.title }}</strong> — {{ similar.book.author }}<br />
                {{ similar.book.publisher }} · {{ similar.book.published_year }}<br />
                Stok {{ similar.book.available_copies }} / {{ similar.book.total_copies }}
              </div>
            </div>
            <div class="modal-footer flex-wrap">
              <button class="btn btn-outline-secondary" :disabled="busy" @click="similar = null">
                Batal
              </button>
              <button class="btn btn-outline-primary" :disabled="busy" @click="addStock">
                Tambah stok
              </button>
              <button class="btn btn-primary" :disabled="busy" @click="save(true)">
                Tetap buat baru
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <ConfirmModal
      :show="!!delTarget"
      title="Hapus buku"
      confirm-text="Hapus"
      danger
      :busy="busy"
      :message="`Hapus buku “${delTarget?.title}”?`"
      @confirm="doDelete"
      @cancel="delTarget = null"
    />

    <!-- Kelola jenis -->
    <div v-if="showCats">
      <div class="modal-backdrop fade show"></div>
      <div class="modal fade show d-block" role="dialog" aria-modal="true" style="overflow-y: auto">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Kelola jenis buku</h5>
              <button
                type="button"
                class="btn-close"
                aria-label="Tutup"
                @click="showCats = false"
              ></button>
            </div>
            <div class="modal-body">
              <div v-if="catError" class="alert alert-danger" role="alert">{{ catError }}</div>
              <ul class="list-unstyled">
                <li
                  v-for="c in categories"
                  :key="c.id"
                  class="d-flex align-items-center gap-2 border-bottom py-2"
                >
                  <template v-if="catEditId === c.id">
                    <input v-model="catEditName" class="form-control" aria-label="Nama jenis" />
                    <button class="btn btn-sm btn-primary" :disabled="busy" @click="saveCat(c)">
                      Simpan
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" @click="catEditId = null">
                      Batal
                    </button>
                  </template>
                  <template v-else>
                    <span class="flex-grow-1"
                      >{{ c.name }}
                      <span class="text-muted small">({{ c.books_count }} buku)</span></span
                    >
                    <button class="btn btn-sm btn-outline-primary" @click="startCatEdit(c)">
                      Ubah
                    </button>
                    <button class="btn btn-sm btn-outline-danger" @click="catDel = c">Hapus</button>
                  </template>
                </li>
              </ul>
              <form class="d-flex gap-2" @submit.prevent="addCat">
                <input
                  v-model="newCat"
                  class="form-control"
                  placeholder="Nama jenis baru"
                  aria-label="Nama jenis baru"
                />
                <button class="btn btn-primary" :disabled="busy">Tambah</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
    <ConfirmModal
      :show="!!catDel"
      title="Hapus jenis buku"
      confirm-text="Hapus"
      danger
      :busy="busy"
      :message="`Hapus jenis “${catDel?.name}”?`"
      @confirm="doDelCat"
      @cancel="catDel = null"
    />
  </div>
</template>

<style scoped>
.ow-empty {
  padding: 2.5rem 0;
  color: var(--ow-ink-soft);
}
.ow-brows {
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  overflow: hidden;
  transition: opacity 0.15s ease;
}
.ow-brows.is-loading {
  opacity: 0.6;
}
.ow-brow {
  display: grid;
  grid-template-columns: 44px minmax(0, 2fr) minmax(0, 1.2fr) 6.5rem auto;
  gap: 0.5rem 1.25rem;
  align-items: center;
  padding: 0.8rem 1rem;
  background: var(--ow-surface);
}
.ow-brow + .ow-brow {
  border-top: 1px solid var(--ow-line);
}
.ow-brow__main,
.ow-brow__place,
.ow-brow__stock {
  display: flex;
  flex-direction: column;
  min-width: 0;
  align-items: flex-start;
}
.ow-brow__title {
  font-family: var(--ow-font-display);
  font-weight: 600;
  line-height: 1.3;
}
.ow-brow__meta {
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-brow__place {
  font-size: 0.925rem;
  gap: 0.1rem;
}
.ow-brow__num {
  font-family: var(--ow-font-display);
  font-size: 1.35rem;
  font-weight: 600;
  line-height: 1.1;
  color: var(--ow-daun);
  font-variant-numeric: lining-nums tabular-nums;
}
.ow-brow__num small {
  font-size: 0.6em;
  font-weight: 500;
  color: var(--ow-ink-soft);
}
.ow-brow__stock.is-out .ow-brow__num {
  color: var(--ow-bata);
}
.ow-brow__actions {
  display: flex;
  gap: 0.4rem;
  justify-content: flex-end;
}
@media (max-width: 991.98px) {
  .ow-brow {
    grid-template-columns: 44px minmax(0, 1fr) auto;
  }
  .ow-brow__place {
    grid-column: 2;
  }
  .ow-brow__stock {
    grid-column: 3;
    grid-row: 1;
    align-items: flex-end;
  }
  .ow-brow__actions {
    grid-column: 2 / -1;
    justify-content: flex-start;
  }
  .ow-brow__cover {
    grid-row: 1 / span 2;
    align-self: start;
  }
}
</style>
