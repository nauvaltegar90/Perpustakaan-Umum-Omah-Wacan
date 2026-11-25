<script setup>
import { useUiStore } from '@/stores/ui'
const ui = useUiStore()
</script>

<template>
  <div class="position-fixed top-0 end-0 p-3" style="z-index: 2000; max-width: 100%; width: 380px">
    <div
      v-for="t in ui.toasts"
      :key="t.id"
      class="alert d-flex justify-content-between align-items-start gap-2 shadow-sm mb-2"
      :class="t.type === 'success' ? 'alert-success' : 'alert-danger'"
      :role="t.type === 'success' ? 'status' : 'alert'"
    >
      <span>{{ t.message }}</span>
      <button
        type="button"
        class="btn-close"
        aria-label="Tutup"
        @click="ui.removeToast(t.id)"
      ></button>
    </div>
  </div>
</template>
