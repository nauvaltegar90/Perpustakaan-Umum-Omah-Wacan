<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import BookCover from './BookCover.vue'
import { COVER_TYPES, COVER_MAX_BYTES } from '@/services/bookService'

/*
 * Pemilih sampul di form buku (admin). Tidak mengunggah sendiri: induknya yang
 * mengirim berkas setelah data buku tersimpan. v-model:file, v-model:removed, v-model:error.
 */
const props = defineProps({
  file: { type: Object, default: null },
  removed: { type: Boolean, default: false },
  currentUrl: { type: String, default: null },
  title: { type: String, default: '' },
  author: { type: String, default: '' },
  categoryId: { type: [Number, String], default: null },
  error: { type: String, default: '' },
})
const emit = defineEmits(['update:file', 'update:removed', 'update:error'])

const input = ref(null)
const preview = ref(null)

watch(
  () => props.file,
  (f) => {
    if (preview.value) URL.revokeObjectURL(preview.value)
    preview.value = f ? URL.createObjectURL(f) : null
  },
  { immediate: true },
)
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value))

const shownSrc = computed(() => preview.value || (props.removed ? null : props.currentUrl))
const hasCover = computed(() => !!shownSrc.value)

function pick(event) {
  const f = event.target.files?.[0]
  event.target.value = ''
  if (!f) return
  if (!COVER_TYPES.includes(f.type)) {
    emit('update:error', 'Sampul harus berupa gambar JPG, PNG, atau WebP.')
    return
  }
  if (f.size > COVER_MAX_BYTES) {
    emit('update:error', 'Ukuran gambar sampul maksimal 2 MB.')
    return
  }
  emit('update:error', '')
  emit('update:removed', false)
  emit('update:file', f)
}

function clear() {
  emit('update:error', '')
  emit('update:file', null)
  emit('update:removed', true)
}

function undoRemove() {
  emit('update:removed', false)
}
</script>

<template>
  <div class="ow-coverfield">
    <div class="ow-coverfield__preview">
      <BookCover
        :title="title || 'Judul buku'"
        :author="author"
        :category-id="categoryId"
        :src="shownSrc"
      />
    </div>
    <div class="ow-coverfield__body">
      <span id="cover-label" class="form-label d-block mb-1"
        >Sampul <span class="text-muted">(opsional)</span></span
      >
      <p class="small text-muted mb-2">
        JPG, PNG, atau WebP, maksimal 2 MB. Gambar tegak 2:3 paling pas, misalnya 600 × 900
        piksel. Tanpa gambar, sampul dibuat otomatis dari judul seperti di samping.
      </p>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary" @click="input.click()">
          <i class="bi bi-image" aria-hidden="true"></i>{{ hasCover ? 'Ganti gambar' : 'Pilih gambar' }}
        </button>
        <button v-if="hasCover" type="button" class="btn btn-sm btn-outline-danger" @click="clear">
          Hapus sampul
        </button>
        <button
          v-if="removed && currentUrl && !file"
          type="button"
          class="btn btn-sm btn-outline-secondary"
          @click="undoRemove"
        >
          Batal hapus
        </button>
      </div>
      <p v-if="file" class="small mt-2 mb-0 text-truncate">Dipilih: {{ file.name }}</p>
      <p v-else-if="removed && currentUrl" class="small mt-2 mb-0 text-muted">
        Sampul akan dihapus saat disimpan.
      </p>
      <div v-if="error" class="invalid-feedback d-block">{{ error }}</div>
      <input
        ref="input"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        class="visually-hidden"
        tabindex="-1"
        aria-labelledby="cover-label"
        @change="pick"
      />
    </div>
  </div>
</template>

<style scoped>
.ow-coverfield {
  display: grid;
  grid-template-columns: 96px 1fr;
  gap: 1rem;
  align-items: start;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--ow-line);
}
.ow-coverfield__body {
  min-width: 0;
}
</style>
