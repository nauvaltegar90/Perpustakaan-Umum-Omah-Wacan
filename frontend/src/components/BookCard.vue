<script setup>
import BookCover from './BookCover.vue'

defineProps({
  book: { type: Object, required: true },
  mode: { type: String, default: 'public' },
})

defineEmits(['order'])
</script>

<template>
  <div class="ow-card h-100 d-flex flex-column p-3">
    <router-link :to="`/books/${book.id}`" class="text-decoration-none text-reset mb-3">
      <BookCover :book="book" />
    </router-link>

    <div class="mb-1">
      <span class="badge bg-light text-dark border small">{{ book.category?.name }}</span>
      <span
        v-if="book.print_status === 'out_of_print'"
        class="badge ms-1 small"
        style="background-color: #eeede8; color: #6b6b66"
      >
        Tidak diterbitkan lagi
      </span>
    </div>

    <router-link :to="`/books/${book.id}`" class="text-decoration-none text-reset">
      <h2 class="h6 mb-1 text-truncate" :title="book.title">{{ book.title }}</h2>
    </router-link>
    <p class="text-ow-muted small mb-3 text-truncate">{{ book.author }}</p>

    <div
      class="mt-auto pt-2 border-top border-ow d-flex justify-content-between align-items-center gap-2"
    >
      <span
        v-if="book.available_copies > 0"
        class="badge px-2 py-1"
        style="background-color: #e6f4ea; color: #2e7d4f"
      >
        Tersedia {{ book.available_copies }}
      </span>
      <span v-else class="badge px-2 py-1" style="background-color: #eeede8; color: #6b6b66">
        Habis
      </span>

      <button
        type="button"
        class="btn btn-ow-primary btn-sm px-3"
        style="min-height: 36px"
        :disabled="book.available_copies <= 0"
        @click="$emit('order', book)"
      >
        Pesan
      </button>
    </div>
  </div>
</template>
