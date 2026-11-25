<script setup>
defineProps({ message: { type: String, required: true }, retry: { type: Boolean, default: false } })
defineEmits(['retry'])
</script>

<template>
  <div
    class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2"
    role="alert"
  >
    <span>{{ message }}</span>
    <button
      v-if="retry"
      type="button"
      class="btn btn-sm btn-outline-danger"
      @click="$emit('retry')"
    >
      Coba lagi
    </button>
  </div>
</template>
