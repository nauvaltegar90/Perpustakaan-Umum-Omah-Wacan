<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import BookCover from './BookCover.vue'

const props = defineProps({
  book: { type: Object, required: true },
  to: { type: Object, required: true },
})

const inStock = computed(() => props.book.available_copies > 0)
const categoryName = computed(() => (props.book.category?.name ?? '').replace(/^Buku\s+/i, ''))
</script>

<template>
  <article class="ow-book">
    <RouterLink :to="to" class="ow-book__cover" tabindex="-1" aria-hidden="true">
      <BookCover
        :title="book.title"
        :author="book.author"
        :category-id="book.category?.id"
        :src="book.cover_url"
      />
    </RouterLink>

    <div class="ow-book__body">
      <h2 class="ow-book__title">
        <RouterLink :to="to">{{ book.title }}</RouterLink>
      </h2>
      <p class="ow-book__author">{{ book.author }}</p>

      <p class="ow-book__stock" :class="inStock ? 'is-in' : 'is-out'">
        <template v-if="inStock">
          Tersedia {{ book.available_copies }} dari {{ book.total_copies }}
        </template>
        <template v-else>Sedang dipinjam semua</template>
      </p>

      <p class="ow-book__meta">
        <span v-if="categoryName">{{ categoryName }}</span>
        <span v-if="book.shelf_location"
          ><i class="bi bi-bookshelf" aria-hidden="true"></i> {{ book.shelf_location }}</span
        >
      </p>
      <p v-if="book.print_status === 'out_of_print'" class="ow-book__note">
        Tidak diterbitkan lagi
      </p>

      <div v-if="$slots.default" class="ow-book__action"><slot /></div>
    </div>
  </article>
</template>

<style scoped>
.ow-book {
  display: grid;
  grid-template-columns: 116px 1fr;
  gap: 1.1rem;
  align-items: start;
}
.ow-book__cover {
  display: block;
  transition: transform 0.18s ease;
}
.ow-book:hover .ow-book__cover {
  transform: translateY(-2px);
}
.ow-book__body {
  min-width: 0;
  display: flex;
  flex-direction: column;
  padding-top: 0.15rem;
}
.ow-book__title {
  font-size: 1.125rem;
  line-height: 1.25;
  margin: 0 0 0.2rem;
}
.ow-book__title a {
  color: var(--ow-ink);
  text-decoration: none;
}
.ow-book__title a:hover {
  color: var(--ow-tarum);
  text-decoration: underline;
}
.ow-book__author {
  margin: 0 0 0.65rem;
  color: var(--ow-ink-soft);
  font-size: 0.925rem;
}
.ow-book__stock {
  margin: 0 0 0.2rem;
  font-size: 0.9rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.ow-book__stock::before {
  content: '';
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 50%;
  background: currentColor;
  flex: none;
}
.ow-book__stock.is-in {
  color: var(--ow-daun);
}
.ow-book__stock.is-out {
  color: var(--ow-bata);
}
.ow-book__meta {
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 0.9rem;
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-book__note {
  margin: 0.2rem 0 0;
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
  font-style: italic;
}
.ow-book__action {
  margin-top: 0.85rem;
}
@media (max-width: 575.98px) {
  .ow-book {
    grid-template-columns: 84px 1fr;
    gap: 0.95rem;
  }
}
@media (prefers-reduced-motion: reduce) {
  .ow-book:hover .ow-book__cover {
    transform: none;
  }
}
</style>
