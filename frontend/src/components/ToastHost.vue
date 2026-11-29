<script setup>
import { useUiStore } from '@/stores/ui'
const ui = useUiStore()
</script>

<template>
  <div class="ow-toasts">
    <TransitionGroup name="ow-toast">
      <div
        v-for="t in ui.toasts"
        :key="t.id"
        class="ow-toast"
        :class="`is-${t.type}`"
        :role="t.type === 'success' ? 'status' : 'alert'"
        @mouseenter="ui.holdToast(t.id)"
        @mouseleave="ui.startTimer(t.id)"
        @focusin="ui.holdToast(t.id)"
        @focusout="ui.startTimer(t.id)"
      >
        <i
          class="bi ow-toast__icon"
          :class="t.type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'"
          aria-hidden="true"
        ></i>
        <span class="ow-toast__msg">{{ t.message }}</span>
        <button
          v-if="t.action"
          type="button"
          class="ow-toast__action"
          :disabled="t.busy"
          @click="ui.runToastAction(t.id)"
        >
          <span v-if="t.busy" class="spinner-border spinner-border-sm" aria-hidden="true"></span>
          {{ t.action.label }}
        </button>
        <button
          type="button"
          class="ow-toast__close"
          aria-label="Tutup pemberitahuan"
          @click="ui.removeToast(t.id)"
        >
          <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.ow-toasts {
  position: fixed;
  left: 50%;
  bottom: 1.25rem;
  transform: translateX(-50%);
  z-index: 2000;
  width: min(460px, calc(100% - 2rem));
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  pointer-events: none;
}
/* Di ponsel ada navigasi bawah setinggi 56px. */
@media (max-width: 767.98px) {
  .ow-toasts {
    bottom: calc(56px + 0.75rem);
  }
}
.ow-toast {
  pointer-events: auto;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  min-height: 52px;
  padding: 0.45rem 0.45rem 0.45rem 0.9rem;
  border-radius: 10px;
  background: var(--ow-tarum-dark);
  color: #f4f5f1;
  box-shadow: 0 10px 28px -12px rgba(16, 22, 44, 0.55);
  font-size: 0.925rem;
  line-height: 1.35;
}
.ow-toast__icon {
  flex: none;
  font-size: 1.05rem;
}
.is-success .ow-toast__icon {
  color: #9fd1ac;
}
.is-error .ow-toast__icon {
  color: #f2a99c;
}
.ow-toast__msg {
  flex: 1;
  min-width: 0;
  padding-block: 0.35rem;
}
.ow-toast__action {
  flex: none;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  min-height: 38px;
  padding: 0 0.9rem;
  border: 1px solid rgba(244, 245, 241, 0.35);
  border-radius: 6px;
  background: transparent;
  color: #fff;
  font-weight: 600;
  font-size: 0.875rem;
}
.ow-toast__action:hover:not(:disabled) {
  background: rgba(255, 255, 255, 0.1);
}
.ow-toast__close {
  flex: none;
  width: 38px;
  height: 38px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: rgba(244, 245, 241, 0.7);
}
.ow-toast__close:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.08);
}
.ow-toast :focus-visible {
  outline-color: #fff;
}

.ow-toast-enter-active,
.ow-toast-leave-active {
  transition:
    opacity 0.18s ease,
    transform 0.18s ease;
}
.ow-toast-enter-from,
.ow-toast-leave-to {
  opacity: 0;
  transform: translateY(8px);
}
</style>
