<script setup>
import { ref, computed, watch } from 'vue'

/*
 * Sampul buku. Bila ada foto sampul (src), foto itu yang tampil; bila tidak ada
 * atau gagal dimuat, tampil sampul kain yang disusun dari tipografi.
 * Warna kain mengikuti jenis buku, jadi rak yang sejenis terlihat serumpun.
 */
const props = defineProps({
  title: { type: String, default: '' },
  author: { type: String, default: '' },
  categoryId: { type: [Number, String], default: null },
  src: { type: String, default: null },
  size: { type: String, default: 'md' },
})

const failed = ref(false)
watch(
  () => props.src,
  () => (failed.value = false),
)
const showImage = computed(() => !!props.src && !failed.value)

// soga, hijau daun tua, tarum, manggis, zaitun
const cloths = ['#8a5a2b', '#36553f', '#23346a', '#6b2f3f', '#5a5530']

const cloth = computed(() => {
  const id = Number(props.categoryId)
  if (id > 0) return cloths[(id - 1) % cloths.length]
  let h = 0
  for (const c of props.title) h = (h * 31 + c.charCodeAt(0)) % 997
  return cloths[h % cloths.length]
})

// Judul pendek boleh besar; judul panjang mengecil. Kata terpanjang harus muat
// satu baris (ruang teks ±62cqw, satu huruf Literata tebal ±0,68em) agar tidak terpotong.
const titleSize = computed(() => {
  const n = props.title.length
  const byLength = n <= 12 ? 16 : n <= 22 ? 14 : n <= 34 ? 12.5 : 11
  const longest = Math.max(...props.title.split(/\s+/).map((w) => w.length), 1)
  const byWord = 62 / (longest * 0.68)
  return `${Math.min(byLength, byWord).toFixed(2)}cqw`
})
</script>

<template>
  <div
    class="ow-cover"
    :class="[`ow-cover--${size}`, { 'has-image': showImage }]"
    :style="{ '--cloth': cloth, '--title-size': titleSize }"
    aria-hidden="true"
  >
    <img
      v-if="showImage"
      :src="src"
      alt=""
      class="ow-cover__img"
      loading="lazy"
      decoding="async"
      @error="failed = true"
    />
    <div v-else class="ow-cover__frame">
      <span class="ow-cover__title">{{ title }}</span>
      <span v-if="author" class="ow-cover__author">{{ author }}</span>
    </div>
  </div>
</template>

<style scoped>
.ow-cover {
  container-type: inline-size;
  position: relative;
  width: 100%;
  aspect-ratio: 2 / 3;
  background-color: var(--cloth);
  color: #f1e9da;
  border-radius: 2px 4px 4px 2px;
  overflow: hidden;
  box-shadow:
    inset 0 0 0 1px rgba(0, 0, 0, 0.18),
    0 1px 2px rgba(30, 36, 34, 0.18),
    0 6px 14px -8px rgba(30, 36, 34, 0.45);
}
.ow-cover__img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
/* Foto sampul tidak diberi anyaman kain; engsel punggung tetap, dibuat lebih tipis. */
.ow-cover.has-image::after {
  display: none;
}
.ow-cover.has-image::before {
  z-index: 1;
  width: 4%;
  background: linear-gradient(90deg, rgba(0, 0, 0, 0.28), rgba(0, 0, 0, 0.06));
}
/* Engsel punggung buku. */
.ow-cover::before {
  content: '';
  position: absolute;
  inset: 0 auto 0 0;
  width: 7%;
  background: rgba(0, 0, 0, 0.24);
  box-shadow: 1px 0 0 rgba(255, 255, 255, 0.14);
}
/* Anyaman kain, sangat halus. */
.ow-cover::after {
  content: '';
  position: absolute;
  inset: 0;
  pointer-events: none;
  background-image:
    repeating-linear-gradient(0deg, rgba(255, 255, 255, 0.04) 0 1px, transparent 1px 3px),
    repeating-linear-gradient(90deg, rgba(0, 0, 0, 0.05) 0 1px, transparent 1px 3px);
}
.ow-cover__frame {
  position: absolute;
  inset: 6% 6% 6% 12%;
  border: 1px solid rgba(241, 233, 218, 0.42);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 8cqw 6cqw 6cqw;
  z-index: 1;
}
.ow-cover__title {
  font-family: var(--ow-font-display);
  font-size: var(--title-size);
  font-weight: 600;
  line-height: 1.12;
  letter-spacing: -0.01em;
  text-wrap: balance;
  overflow-wrap: normal;
  word-break: keep-all;
}
.ow-cover__author {
  font-family: var(--ow-font-ui);
  font-size: 6.5cqw;
  font-weight: 500;
  line-height: 1.25;
  opacity: 0.82;
}
/* Gambar mini (misalnya di tabel): teks terlalu kecil untuk dibaca, cukup warna kainnya. */
@container (max-width: 60px) {
  .ow-cover__frame {
    display: none;
  }
}
@container (max-width: 130px) {
  .ow-cover__author {
    display: none;
  }
  .ow-cover__frame {
    padding: 8cqw 6cqw;
  }
}
</style>
