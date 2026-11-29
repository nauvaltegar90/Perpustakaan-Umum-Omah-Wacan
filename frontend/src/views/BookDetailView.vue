<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import * as bookService from '@/services/bookService'
import { useAuthStore } from '@/stores/auth'
import { useOrderBook } from '@/composables/useOrderBook'
import BookCover from '@/components/BookCover.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import AlertMessage from '@/components/AlertMessage.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import { errorText } from '@/utils/labels'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const book = ref(null)
const loading = ref(true)
const error = ref('')
const back = computed(() => (route.path.startsWith('/member') ? '/member/catalog' : '/catalog'))

async function load() {
  loading.value = true
  error.value = ''
  try {
    book.value = await bookService.get(route.params.id)
  } catch (e) {
    if (e.response?.status === 404)
      router.replace({ name: 'not-found', params: { pathMatch: 'buku' } })
    else error.value = errorText(e)
  } finally {
    loading.value = false
  }
}
const order = useOrderBook(load)
onMounted(load)
watch(() => route.params.id, load)
</script>

<template>
  <div>
    <router-link :to="back" class="d-inline-block mb-3"
      ><i class="bi bi-arrow-left"></i> Kembali ke katalog</router-link
    >
    <LoadingSpinner v-if="loading" />
    <AlertMessage v-else-if="error" :message="error" retry @retry="load" />
    <div v-else-if="book" class="row g-4">
      <div class="col-12 col-md-4 col-lg-3"><BookCover
          :title="book.title"
          :author="book.author"
          :category-id="book.category?.id"
          :src="book.cover_url"
          size="lg"
      /></div>
      <div class="col-12 col-md-8 col-lg-9">
        <h1 class="ow-page-title mb-1">{{ book.title }}</h1>
        <div class="text-muted mb-3">{{ book.author }}</div>
        <dl class="row">
          <dt class="col-5 col-sm-3">Jenis</dt>
          <dd class="col-7 col-sm-9">{{ book.category?.name }}</dd>
          <dt class="col-5 col-sm-3">Penerbit</dt>
          <dd class="col-7 col-sm-9">{{ book.publisher || '-' }}</dd>
          <dt class="col-5 col-sm-3">Tahun terbit</dt>
          <dd class="col-7 col-sm-9">{{ book.published_year || '-' }}</dd>
          <dt class="col-5 col-sm-3">ISBN</dt>
          <dd class="col-7 col-sm-9">{{ book.isbn || '-' }}</dd>
          <dt class="col-5 col-sm-3">Lokasi rak</dt>
          <dd class="col-7 col-sm-9">{{ book.shelf_location || '-' }}</dd>
          <dt class="col-5 col-sm-3">Penerbitan</dt>
          <dd class="col-7 col-sm-9"><StatusBadge type="print" :value="book.print_status" /></dd>
          <dt class="col-5 col-sm-3">Stok</dt>
          <dd class="col-7 col-sm-9">
            Tersedia {{ book.available_copies }} dari {{ book.total_copies }}
          </dd>
        </dl>
        <p v-if="book.description">{{ book.description }}</p>
        <button
          v-if="auth.isLoggedIn ? auth.isMember : true"
          class="btn btn-primary"
          :disabled="book.available_copies <= 0"
          @click="order.ask(book)"
        >
          Pesan
        </button>
      </div>
    </div>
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
