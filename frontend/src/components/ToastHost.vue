<script setup>
import { useUiStore } from '@/stores/ui'
const ui = useUiStore()
</script>

<template>
  <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090">
    <div
      v-for="t in ui.toasts"
      :key="t.id"
      class="toast show align-items-center text-white border-0 mb-2"
      :class="t.type === 'success' ? 'bg-success' : 'bg-danger'"
      role="alert"
    >
      <div class="d-flex">
        <div class="toast-body">{{ t.message }}</div>
        <button
          type="button"
          class="btn-close btn-close-white me-2 m-auto"
          aria-label="Tutup"
          @click="ui.removeToast(t.id)"
        ></button>
      </div>
    </div>
  </div>
</template>
