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
      <div class="ow-intro__head">
        <h1 class="ow-intro__title">Mau baca apa hari ini?</h1>
        <p class="ow-intro__lede">
          Pesan dari rumah, lalu ambil bukunya di meja petugas pada jam buka.
        </p>
      </div>

      <form class="ow-search" role="search" @submit.prevent="filters.search = search.trim()">
        <label for="catalog-search" class="visually-hidden">Cari judul atau penulis</label>
        <div class="ow-search__field">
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
        <button type="submit" class="btn btn-primary ow-search__btn">Cari</button>
      </form>

      <div class="ow-pills" role="group" aria-label="Saring menurut jenis buku">
        <button
          type="button"
          class="ow-pill"
          :class="{ active: filters.category_id === '' }"
          :aria-pressed="filters.category_id === ''"
          @click="filters.category_id = ''"
        >
          Semua jenis <span class="ow-pill__count">{{ totalBooks || '' }}</span>
        </button>
        <button
          v-for="c in categories"
          :key="c.id"
          type="button"
          class="ow-pill"
          :class="{ active: filters.category_id === c.id }"
          :aria-pressed="filters.category_id === c.id"
          @click="filters.category_id = c.id"
        >
          {{ shortName(c.name) }} <span class="ow-pill__count">{{ c.books_count }}</span>
        </button>
      </div>
    </section>

    <div v-if="memberMode && quota" class="mb-3">
      <QuotaBadge :active="quota.active" :max="quota.max" />
    </div>

    <p v-if="!error && items.length" class="ow-count" aria-live="polite">
      <strong>{{ resultLabel }}</strong> ditemukan
    </p>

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
/* ---------- Bingkai pencarian ---------- */
.ow-intro {
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 14px;
  padding: 2rem 2rem 1.75rem;
  margin-bottom: 1.75rem;
}
.ow-intro__head {
  padding-bottom: 1.5rem;
  margin-bottom: 1.5rem;
  border-bottom: 1px solid var(--ow-line);
}
.ow-intro__title {
  font-size: clamp(1.875rem, 1.4rem + 1.8vw, 2.75rem);
  line-height: 1.08;
  letter-spacing: -0.025em;
  font-weight: 600;
  margin: 0 0 0.6rem;
}
.ow-intro__lede {
  color: var(--ow-ink-soft);
  font-size: 1.05rem;
  margin: 0;
  max-width: 38rem;
}
.ow-search {
  display: flex;
  gap: 0.75rem;
}
.ow-search__field {
  position: relative;
  flex: 1;
  min-width: 0;
}
.ow-search__btn {
  min-height: 54px;
  padding-inline: 1.75rem;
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
/* ---------- Pil jenis buku ---------- */
.ow-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 1.1rem;
}
.ow-pill {
  min-height: 40px;
  padding: 0 0.95rem;
  border: 1px solid var(--ow-line);
  border-radius: 8px;
  background: var(--ow-paper);
  color: var(--ow-ink);
  font-size: 0.9rem;
  font-weight: 500;
  white-space: nowrap;
  transition:
    background-color 0.15s ease,
    border-color 0.15s ease,
    color 0.15s ease;
}
.ow-pill:hover {
  border-color: var(--ow-tarum);
  color: var(--ow-tarum);
}
.ow-pill.active {
  background: var(--ow-tarum);
  border-color: var(--ow-tarum);
  color: #fff;
  font-weight: 600;
}
.ow-pill__count {
  font-size: 0.8em;
  margin-left: 0.2rem;
  opacity: 0.7;
  font-variant-numeric: tabular-nums;
}

/* ---------- Hasil ---------- */
.ow-count {
  margin: 0 0 1rem;
  font-size: 0.9rem;
  color: var(--ow-ink-soft);
}
.ow-count strong {
  color: var(--ow-ink);
}
.ow-shelf {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1.5rem;
  transition: opacity 0.15s ease;
}
.ow-shelf.is-loading {
  opacity: 0.55;
}
.ow-pages {
  margin-top: 3rem !important;
}
@media (max-width: 1199.98px) {
  .ow-shelf {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
@media (max-width: 767.98px) {
  .ow-shelf {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
  }
  .ow-intro {
    padding: 1.35rem 1.1rem 1.25rem;
  }
  .ow-intro__head {
    padding-bottom: 1.1rem;
    margin-bottom: 1.1rem;
  }
}
@media (max-width: 575.98px) {
  .ow-search__btn {
    padding-inline: 1.1rem;
  }
  /* Di ponsel pil digulir menyamping agar bingkai tidak terlalu tinggi. */
  .ow-pills {
    flex-wrap: nowrap;
    overflow-x: auto;
    scrollbar-width: none;
    margin-inline: -1.1rem;
    padding-inline: 1.1rem;
  }
  .ow-pills::-webkit-scrollbar {
    display: none;
  }
}
</style>
