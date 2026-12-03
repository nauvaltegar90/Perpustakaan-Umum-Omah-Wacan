<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

/*
 * Kartu buku di katalog. Seluruh kartu bisa diklik ke halaman detail (lewat tautan
 * judul yang direntangkan); tombol di slot tetap bisa diklik sendiri.
 * Sampul: foto bila admin sudah mengunggah, bila belum bidang kosong.
 */
const props = defineProps({
  book: { type: Object, required: true },
  to: { type: Object, required: true },
})

const inStock = computed(() => props.book.available_copies > 0)
const categoryName = computed(() => (props.book.category?.name ?? '').replace(/^Buku\s+/i, ''))
</script>

<template>
  <article class="ow-book">
    <div class="ow-book__cover">
      <img
        v-if="book.cover_url"
        :src="book.cover_url"
        alt=""
        loading="lazy"
        decoding="async"
      />
      <i v-else class="bi bi-book" aria-hidden="true"></i>
    </div>

    <div class="ow-book__body">
      <p class="ow-book__meta">
        <span v-if="categoryName" class="ow-book__cat">{{ categoryName }}</span>
        <span v-if="book.published_year" class="ow-book__year">{{ book.published_year }}</span>
      </p>

      <h2 class="ow-book__title">
        <RouterLink :to="to" class="ow-book__link">{{ book.title }}</RouterLink>
      </h2>
      <p class="ow-book__author">{{ book.author }}</p>

      <div class="ow-book__foot">
        <p v-if="book.shelf_location" class="ow-book__shelf">
          Rak: <strong>{{ book.shelf_location }}</strong>
        </p>
        <p class="ow-book__stock" :class="inStock ? 'is-in' : 'is-out'">
          <template v-if="inStock">
            Tersedia {{ book.available_copies }} dari {{ book.total_copies }} eksemplar
          </template>
          <template v-else>Sedang dipinjam semua</template>
        </p>
        <p v-if="book.print_status === 'out_of_print'" class="ow-book__note">
          Tidak diterbitkan lagi
        </p>

        <div v-if="$slots.default" class="ow-book__action"><slot /></div>
      </div>
    </div>
  </article>
</template>

<style scoped>
.ow-book {
  position: relative;
  display: flex;
  flex-direction: column;
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 12px;
  overflow: hidden;
  transition:
    border-color 0.15s ease,
    transform 0.22s ease,
    box-shadow 0.22s ease;
}
/* Seluruh kartu (sampul + keterangan) terangkat bersama saat disorot atau dipilih keyboard. */
.ow-book:hover,
.ow-book:focus-within {
  border-color: var(--ow-tarum);
  transform: translateY(-4px);
  box-shadow: 0 18px 32px -18px rgba(26, 68, 52, 0.45);
}
.ow-book:active {
  transform: translateY(-1px);
  box-shadow: 0 6px 14px -8px rgba(26, 68, 52, 0.4);
}

/* ---------- Sampul ---------- */
.ow-book__cover {
  aspect-ratio: 4 / 5;
  background: var(--ow-tarum-tint);
  overflow: hidden;
  display: grid;
  place-items: center;
}
.ow-book__cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: top;
  transition: transform 0.3s ease;
}
.ow-book:hover .ow-book__cover img {
  transform: scale(1.03);
}
.ow-book__cover .bi {
  font-size: 2.25rem;
  color: rgba(36, 91, 69, 0.22);
}

/* ---------- Isi ---------- */
.ow-book__body {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 1rem 1.1rem 1.1rem;
}
.ow-book__meta {
  margin: 0 0 0.45rem;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0 0.5rem;
  font-size: 0.8rem;
}
.ow-book__cat {
  color: var(--ow-soga);
  font-weight: 600;
}
.ow-book__year {
  color: var(--ow-ink-soft);
  font-variant-numeric: tabular-nums;
}
.ow-book__cat + .ow-book__year::before {
  content: '';
  display: inline-block;
  width: 3px;
  height: 3px;
  border-radius: 50%;
  background: currentColor;
  vertical-align: middle;
  margin: 0 0.5rem 0 0;
  opacity: 0.7;
}
.ow-book__title {
  font-family: var(--ow-font-ui);
  font-size: 1.05rem;
  font-weight: 700;
  line-height: 1.3;
  letter-spacing: 0;
  margin: 0 0 0.3rem;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.ow-book__link {
  color: var(--ow-ink);
  text-decoration: none;
  transition: color 0.15s ease;
}
/* Tautan judul direntangkan menutupi kartu, jadi seluruh kartu bisa diklik. */
.ow-book__link::after {
  content: '';
  position: absolute;
  inset: 0;
  z-index: 1;
}
.ow-book__link:focus-visible {
  outline: none;
}
.ow-book:has(.ow-book__link:focus-visible) {
  outline: 2px solid var(--ow-tarum);
  outline-offset: 2px;
}
.ow-book:hover .ow-book__link,
.ow-book__link:focus-visible {
  color: var(--ow-tarum);
}
.ow-book__author {
  margin: 0;
  font-size: 0.875rem;
  color: var(--ow-ink-soft);
}

.ow-book__foot {
  margin-top: auto;
  padding-top: 0.75rem;
}
.ow-book__foot::before {
  content: '';
  display: block;
  border-top: 1px solid var(--ow-line);
  margin-bottom: 0.65rem;
}
.ow-book__shelf {
  margin: 0 0 0.15rem;
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-book__shelf strong {
  color: var(--ow-ink);
  font-weight: 600;
}
.ow-book__stock {
  margin: 0;
  font-size: 0.85rem;
  font-weight: 600;
}
.ow-book__stock.is-in {
  color: var(--ow-daun);
}
.ow-book__stock.is-out {
  color: var(--ow-bata);
}
.ow-book__note {
  margin: 0.15rem 0 0;
  font-size: 0.8rem;
  font-style: italic;
  color: var(--ow-ink-soft);
}
.ow-book__action {
  position: relative;
  z-index: 2;
  margin-top: 0.85rem;
}
.ow-book__action :deep(.btn) {
  width: 100%;
}

@media (max-width: 575.98px) {
  .ow-book__body {
    padding: 0.8rem 0.85rem 0.9rem;
  }
  .ow-book__title {
    font-size: 0.95rem;
  }
}
@media (prefers-reduced-motion: reduce) {
  .ow-book:hover,
  .ow-book:focus-within,
  .ow-book:active,
  .ow-book:hover .ow-book__cover img {
    transform: none;
  }
}
</style>
