<script setup>
defineProps({
  show: Boolean,
  title: String,
  submitText: { type: String, default: 'Simpan' },
  busy: Boolean,
  error: { type: String, default: '' },
  size: { type: String, default: '' }, // '' | 'lg'
})
defineEmits(['submit', 'cancel'])
</script>

<template>
  <div v-if="show">
    <div class="modal-backdrop fade show"></div>
    <div
      class="modal fade show d-block"
      tabindex="-1"
      role="dialog"
      aria-modal="true"
      style="overflow-y: auto"
    >
      <div class="modal-dialog modal-dialog-centered" :class="size ? `modal-${size}` : ''">
        <form class="modal-content" novalidate @submit.prevent="$emit('submit')">
          <div class="modal-header">
            <h5 class="modal-title">{{ title }}</h5>
            <button
              type="button"
              class="btn-close"
              aria-label="Tutup"
              @click="$emit('cancel')"
            ></button>
          </div>
          <div class="modal-body">
            <div v-if="error" class="alert alert-danger" role="alert">{{ error }}</div>
            <slot />
          </div>
          <div class="modal-footer">
            <slot name="footer-extra" />
            <button
              type="button"
              class="btn btn-outline-secondary"
              :disabled="busy"
              @click="$emit('cancel')"
            >
              Batal
            </button>
            <button type="submit" class="btn btn-primary" :disabled="busy">
              <span v-if="busy" class="spinner-border spinner-border-sm"></span>{{ submitText }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
