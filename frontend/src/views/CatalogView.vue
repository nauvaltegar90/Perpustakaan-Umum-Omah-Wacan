<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import * as bookService from '@/services/bookService'
import * as categoryService from '@/services/categoryService'
import * as loanService from '@/services/loanService'
import { useAuthStore } from '@/stores/auth'
import { useDebounce } from '@/composables/useDebounce'
import { usePaginatedList } from '@/composables/usePaginatedList'
import { useOrderBook } from '@/composables/useOrderBook'
import BookCard from '@/components/BookCard.vue'
import PaginationBar from '@/components/PaginationBar.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import EmptyState from '@/components/EmptyState.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import QuotaBadge from '@/components/QuotaBadge.vue'

const route = useRoute()
const auth = useAuthStore()
const memberMode = computed(() => route.path.startsWith('/member') && auth.isMember)
const canOrder = computed(() => (auth.isLoggedIn ? auth.isMember : true))

const search = ref('')
const debounced = useDebounce(search)
const filters = reactive({ search: '', category_id: '' })
const categories = ref([])
const quota = ref(null)

const { items, meta, loading, error, page, load } = usePaginatedList(bookService.list, filters, 12)

watch(debounced, (v) => (filters.search = v.trim()))

const shortName = (name) => name.replace(/^Buku\s+/i, '')
const totalBooks = computed(() => categories.value.reduce((n, c) => n + (c.books_count ?? 0), 0))
const activeCategory = computed(() => categories.value.find((c) => c.id === filters.category_id))

const resultLabel = computed(() => {
  const total = meta.value.total ?? items.value.length
  let label = `${total} judul`
  if (activeCategory.value) label += ` ${shortName(activeCategory.value.name).toLowerCase()}`
  if (filters.search) label += ` untuk “${filters.search}”`
  return label
})

const emptyMessage = computed(() =>
  filters.search
    ? `Tidak ada judul atau penulis yang cocok dengan “${filters.search}”. Coba kata lain.`
    : 'Belum ada buku di jenis ini.',
)

function resetFilters() {
  search.value = ''
  filters.search = ''
  filters.category_id = ''
}

async function loadQuota() {
  if (!memberMode.value) return
  try {
    quota.value = await loanService.myQuota()
  } catch {
    quota.value = null
  }
}

const order = useOrderBook(async () => {
  await Promise.all([load(), loadQuota()])
})

function detailRoute(book) {
  return { name: memberMode.value ? 'member-book-detail' : 'book-detail', params: { id: book.id } }
}

onMounted(async () => {
  try {
    categories.value = await categoryService.list()
  } catch {
    categories.value = []
  }
  loadQuota()
})
</script>

<template>
  <div>
    <section class="ow-intro">
      <h1 class="ow-intro__title">Mau baca apa hari ini?</h1>
      <p class="ow-intro__lede">
        Pesan dari rumah, lalu ambil bukunya di meja petugas pada jam buka.
      </p>
      <label for="catalog-search" class="visually-hidden">Cari judul atau penulis</label>
      <div class="ow-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input
          id="catalog-search"
          v-model="search"
          type="search"
          class="ow-search__input"
          placeholder="Cari judul atau nama penulis"
          autocomplete="off"
        />
      </div>
    </section>

    <div v-if="memberMode && quota" class="mb-3">
      <QuotaBadge :active="quota.active" :max="quota.max" />
    </div>

    <div class="ow-tabs" role="group" aria-label="Saring menurut jenis buku">
      <button
        type="button"
        class="ow-chip"
        :class="{ active: filters.category_id === '' }"
        :aria-pressed="filters.category_id === ''"
        @click="filters.category_id = ''"
      >
        Semua <span class="ow-chip__count">{{ totalBooks || '' }}</span>
      </button>
      <button
        v-for="c in categories"
        :key="c.id"
        type="button"
        class="ow-chip"
        :class="{ active: filters.category_id === c.id }"
        :aria-pressed="filters.category_id === c.id"
        @click="filters.category_id = c.id"
      >
        {{ shortName(c.name) }} <span class="ow-chip__count">{{ c.books_count }}</span>
      </button>
    </div>

    <p v-if="!error && items.length" class="ow-count" aria-live="polite">{{ resultLabel }}</p>

    <LoadingSpinner v-if="loading && !items.length" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <EmptyState v-else-if="!items.length" icon="bi-search" :message="emptyMessage">
      <button
        v-if="filters.search || filters.category_id"
        type="button"
        class="btn btn-sm btn-outline-primary mt-3"
        @click="resetFilters"
      >
        Tampilkan semua buku
      </button>
    </EmptyState>

    <div v-else class="ow-shelf" :class="{ 'is-loading': loading }">
      <BookCard v-for="b in items" :key="b.id" :book="b" :to="detailRoute(b)">
        <button
          v-if="canOrder"
          type="button"
          class="btn btn-sm btn-outline-primary"
          :disabled="b.available_copies <= 0"
          :aria-label="`Pesan ${b.title}`"
          @click="order.ask(b)"
        >
          Pesan
        </button>
      </BookCard>
    </div>

    <PaginationBar :meta="meta" class="ow-pages" @change="page = $event" />

    <ConfirmModal
      :show="!!order.target.value"
      title="Pesan buku"
      confirm-text="Pesan"
      :busy="order.busy.value"
      @confirm="order.confirm"
      @cancel="order.cancel"
    >
      Pesan buku <strong>“{{ order.target.value?.title }}”</strong>? Setelah dipesan, ambil di
      perpustakaan sebelum batas ambil yang akan ditampilkan.
    </ConfirmModal>
  </div>
</template>

<style scoped>
.ow-intro {
  max-width: 40rem;
  margin-bottom: 2.25rem;
}
.ow-intro__title {
  font-size: clamp(2rem, 1.4rem + 2.6vw, 3.25rem);
  line-height: 1.05;
  letter-spacing: -0.025em;
  font-weight: 600;
  margin: 0 0 0.75rem;
}
.ow-intro__lede {
  color: var(--ow-ink-soft);
  font-size: 1.05rem;
  margin: 0 0 1.5rem;
  max-width: 34rem;
}
.ow-search {
  position: relative;
}
.ow-search .bi {
  position: absolute;
  left: 1rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--ow-ink-soft);
  pointer-events: none;
}
.ow-search__input {
  width: 100%;
  min-height: 54px;
  padding: 0 1rem 0 2.75rem;
  font-size: 1.05rem;
  color: var(--ow-ink);
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  box-shadow: 0 1px 0 rgba(30, 36, 34, 0.04);
}
.ow-search__input::placeholder {
  color: #7c8481;
}
.ow-search__input:focus {
  outline: none;
  border-color: var(--ow-tarum);
  box-shadow: 0 0 0 3px rgba(35, 52, 106, 0.16);
}
.ow-chip__count {
  font-weight: 500;
  font-size: 0.8em;
  color: var(--ow-ink-soft);
  margin-left: 0.15rem;
  font-variant-numeric: tabular-nums;
}
.ow-count {
  margin: 1.25rem 0 1.75rem;
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
}
.ow-shelf {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 2.5rem 2.25rem;
  transition: opacity 0.15s ease;
}
.ow-shelf.is-loading {
  opacity: 0.55;
}
.ow-pages {
  margin-top: 3rem !important;
}
@media (max-width: 575.98px) {
  .ow-intro {
    margin-bottom: 1.75rem;
  }
  .ow-shelf {
    grid-template-columns: 1fr;
    gap: 1.75rem;
  }
}
</style>
