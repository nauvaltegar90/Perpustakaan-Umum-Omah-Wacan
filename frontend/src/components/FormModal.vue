<script setup>
defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, required: true },
  submitText: { type: String, default: 'Simpan' },
  loading: { type: Boolean, default: false },
  size: { type: String, default: '' },
})
defineEmits(['submit', 'close'])
</script>

<template>
  <div
    v-if="show"
    class="modal fade show d-block"
    tabindex="-1"
    style="background-color: rgba(0, 0, 0, 0.5)"
  >
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" :class="size">
      <form class="modal-content" style="border-radius: 12px" @submit.prevent="$emit('submit')">
        <div class="modal-header border-ow">
          <h5 class="modal-title">{{ title }}</h5>
          <button
            type="button"
            class="btn-close"
            :disabled="loading"
            @click="$emit('close')"
          ></button>
        </div>
        <div class="modal-body">
          <slot />
        </div>
        <div class="modal-footer border-ow">
          <button
            type="button"
            class="btn btn-outline-secondary"
            :disabled="loading"
            @click="$emit('close')"
          >
            Batal
          </button>
          <button type="submit" class="btn btn-ow-primary px-4" :disabled="loading">
            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
            {{ submitText }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
