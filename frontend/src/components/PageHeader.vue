<script setup>
import { RouterLink } from 'vue-router'

/*
 * Kepala halaman panel & anggota: jejak lokasi (opsional), judul, satu kalimat
 * keadaan terkini (slot "lede"), dan aksi utama di kanan (slot "actions").
 * Kalimat lede sebaiknya menyebut keadaan nyata, misalnya
 * "4 pesanan menunggu diambil hari ini", bukan sapaan kosong.
 */
defineProps({
  title: { type: String, required: true },
  crumbs: { type: Array, default: () => [] }, // [{ label, to? }]
  card: Boolean, // bungkus jejak lokasi, judul, lede, dan aksi dalam satu kartu
})
</script>

<template>
  <header class="ow-pagehead" :class="{ 'ow-pagehead--card': card }">
    <nav v-if="crumbs.length" class="ow-pagehead__crumbs" aria-label="Lokasi halaman">
      <ol>
        <li v-for="(c, i) in crumbs" :key="i">
          <RouterLink v-if="c.to" :to="c.to">{{ c.label }}</RouterLink>
          <span v-else aria-current="page">{{ c.label }}</span>
        </li>
      </ol>
    </nav>
    <div class="ow-pagehead__row">
      <div class="ow-pagehead__text">
        <h1 class="ow-pagehead__title">{{ title }}</h1>
        <p v-if="$slots.lede" class="ow-pagehead__lede"><slot name="lede" /></p>
      </div>
      <div v-if="$slots.actions" class="ow-pagehead__actions"><slot name="actions" /></div>
    </div>
  </header>
</template>

<style scoped>
.ow-pagehead {
  margin-bottom: 1.75rem;
}
.ow-pagehead--card {
  margin-bottom: 1.5rem;
  padding: 1.25rem 1.5rem;
  background: var(--ow-surface);
  border: 1px solid var(--ow-line);
  border-radius: 8px;
}
@media (max-width: 575.98px) {
  .ow-pagehead--card {
    padding: 1rem;
  }
}
.ow-pagehead__crumbs ol {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin: 0 0 0.6rem;
  padding: 0;
  list-style: none;
  font-size: 0.85rem;
  color: var(--ow-ink-soft);
}
.ow-pagehead__crumbs li + li::before {
  content: '/';
  margin-right: 0.35rem;
  color: var(--ow-line);
}
.ow-pagehead__crumbs a {
  color: var(--ow-ink-soft);
}
.ow-pagehead__crumbs a:hover {
  color: var(--ow-tarum);
}
.ow-pagehead__crumbs [aria-current] {
  color: var(--ow-ink);
}
.ow-pagehead__row {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 1rem 1.5rem;
}
.ow-pagehead__text {
  min-width: 0;
  flex: 1 1 22rem;
}
.ow-pagehead__title {
  margin: 0;
  font-size: clamp(1.75rem, 1.35rem + 1.4vw, 2.375rem);
  line-height: 1.12;
}
.ow-pagehead__lede {
  margin: 0.45rem 0 0;
  max-width: 62ch;
  color: var(--ow-ink-soft);
  font-size: 1rem;
}
.ow-pagehead__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
</style>
