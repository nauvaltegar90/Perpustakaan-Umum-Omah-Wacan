<script setup>
defineProps({
  show: Boolean,
  title: { type: String, default: 'Konfirmasi' },
  message: { type: String, default: '' },
  confirmText: { type: String, default: 'Ya' },
  danger: Boolean,
  busy: Boolean,
  // Tombol konfirmasi tetap mati sampai syarat di dalam isi modal terpenuhi.
  confirmDisabled: Boolean,
})
defineEmits(['confirm', 'cancel'])
</script>

<template>
  <div v-if="show">
    <div class="modal-backdrop fade show"></div>
    <div
      class="modal fade show d-block"
      tabindex="-1"
      role="dialog"
      aria-modal="true"
      @click.self="$emit('cancel')"
    >
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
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
            <slot>{{ message }}</slot>
          </div>
          <div class="modal-footer">
            <button
              type="button"
              class="btn btn-outline-secondary"
              :disabled="busy"
              @click="$emit('cancel')"
            >
              Batal
            </button>
            <button
              type="button"
              class="btn"
              :class="danger ? 'btn-danger' : 'btn-primary'"
              :disabled="busy || confirmDisabled"
              @click="$emit('confirm')"
            >
              <span v-if="busy" class="spinner-border spinner-border-sm"></span>{{ confirmText }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
