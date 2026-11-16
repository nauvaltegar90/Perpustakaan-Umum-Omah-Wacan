<script setup>
defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, required: true },
  message: { type: String, default: '' },
  confirmText: { type: String, default: 'Ya, Lanjutkan' },
  danger: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
})
defineEmits(['confirm', 'cancel'])
</script>

<template>
  <div
    v-if="show"
    class="modal fade show d-block"
    tabindex="-1"
    style="background-color: rgba(0, 0, 0, 0.5)"
  >
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content" style="border-radius: 12px">
        <div class="modal-header border-ow">
          <h5 class="modal-title">{{ title }}</h5>
          <button
            type="button"
            class="btn-close"
            :disabled="loading"
            @click="$emit('cancel')"
          ></button>
        </div>
        <div class="modal-body">
          <p v-if="message" class="mb-0">{{ message }}</p>
          <slot />
        </div>
        <div class="modal-footer border-ow">
          <button
            type="button"
            class="btn btn-outline-secondary"
            :disabled="loading"
            @click="$emit('cancel')"
          >
            Batal
          </button>
          <button
            type="button"
            class="btn"
            :class="danger ? 'btn-ow-danger' : 'btn-ow-primary'"
            :disabled="loading"
            @click="$emit('confirm')"
          >
            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
            {{ confirmText }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
