<script setup>
defineProps({
  message: { type: String, required: true },
  type: { type: String, default: 'danger' },
  retryable: { type: Boolean, default: false },
})
defineEmits(['retry'])
</script>

<template>
  <div
    class="alert d-flex justify-content-between align-items-center"
    :class="`alert-${type}`"
    role="alert"
  >
    <span>{{ message }}</span>
    <button
      v-if="retryable"
      type="button"
      class="btn btn-sm btn-outline-danger ms-3"
      @click="$emit('retry')"
    >
      Coba lagi
    </button>
  </div>
</template>
