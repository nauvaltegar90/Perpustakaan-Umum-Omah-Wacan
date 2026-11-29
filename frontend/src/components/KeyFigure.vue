<script setup>
import { computed, onUnmounted, ref, watch } from 'vue'

/*
 * Angka utama: satu angka besar dengan label di bawahnya. Saat nilainya berubah
 * (misalnya kuota setelah memesan), angka bergulir ke nilai baru supaya pengguna
 * melihat akibat tindakannya. Pada muatan pertama angka langsung tampil.
 *
 * of + meter: tampilkan "2 / 3" beserta ruas kecil sejumlah "of" (maks. 12 ruas).
 */
const props = defineProps({
  value: { type: [Number, String], required: true },
  label: { type: String, required: true },
  of: { type: Number, default: null },
  meter: Boolean,
  format: { type: Function, default: null },
  tone: { type: String, default: 'ink' }, // ink | tarum | soga | daun | bata
  size: { type: String, default: 'lg' }, // lg | md
})

const isNum = computed(() => typeof props.value === 'number' && Number.isFinite(props.value))
const shown = ref(isNum.value ? props.value : 0)
let frame = 0

const reduceMotion = () =>
  typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

watch(
  () => props.value,
  (to, from) => {
    cancelAnimationFrame(frame)
    if (typeof to !== 'number' || typeof from !== 'number' || reduceMotion()) {
      shown.value = typeof to === 'number' ? to : 0
      return
    }
    const start = performance.now()
    const dur = 480
    const step = (t) => {
      const p = Math.min(1, (t - start) / dur)
      const eased = 1 - Math.pow(1 - p, 3)
      shown.value = Math.round(from + (to - from) * eased)
      if (p < 1) frame = requestAnimationFrame(step)
    }
    frame = requestAnimationFrame(step)
  },
)
onUnmounted(() => cancelAnimationFrame(frame))

const display = computed(() => {
  if (!isNum.value) return props.value
  return props.format ? props.format(shown.value) : String(shown.value)
})
const segments = computed(() =>
  props.meter && props.of && props.of <= 12 && isNum.value
    ? Array.from({ length: props.of }, (_, i) => i < props.value)
    : null,
)
</script>

<template>
  <div class="ow-figure" :class="[`tone-${tone}`, `size-${size}`]">
    <p class="ow-figure__value">
      <span>{{ display }}</span>
      <span v-if="of !== null" class="ow-figure__of">/ {{ of }}</span>
    </p>
    <div v-if="segments" class="ow-figure__meter" aria-hidden="true">
      <span v-for="(on, i) in segments" :key="i" :class="{ on }"></span>
    </div>
    <p class="ow-figure__label">{{ label }}</p>
    <p v-if="$slots.default" class="ow-figure__note"><slot /></p>
  </div>
</template>

<style scoped>
.ow-figure {
  --fig: var(--ow-ink);
  min-width: 0;
}
.tone-tarum {
  --fig: var(--ow-tarum);
}
.tone-soga {
  --fig: var(--ow-soga);
}
.tone-daun {
  --fig: var(--ow-daun);
}
.tone-bata {
  --fig: var(--ow-bata);
}
.ow-figure__value {
  margin: 0;
  display: flex;
  align-items: baseline;
  gap: 0.35rem;
  font-family: var(--ow-font-display);
  font-weight: 600;
  line-height: 1;
  letter-spacing: -0.02em;
  font-variant-numeric: lining-nums tabular-nums;
  color: var(--fig);
}
.size-lg .ow-figure__value {
  font-size: clamp(2.5rem, 2rem + 1.6vw, 3.25rem);
}
.size-md .ow-figure__value {
  font-size: 2rem;
}
.ow-figure__of {
  font-size: 0.48em;
  font-weight: 500;
  color: var(--ow-ink-soft);
  letter-spacing: 0;
}
.ow-figure__meter {
  display: flex;
  gap: 4px;
  margin-top: 0.7rem;
  max-width: 14rem;
}
.ow-figure__meter span {
  flex: 1;
  height: 6px;
  border-radius: 2px;
  background: var(--ow-line);
  transition: background-color 0.3s ease;
}
.ow-figure__meter span.on {
  background: var(--fig);
}
.ow-figure__label {
  margin: 0.55rem 0 0;
  font-weight: 600;
  color: var(--ow-ink);
}
.ow-figure__note {
  margin: 0.15rem 0 0;
  font-size: 0.875rem;
  color: var(--ow-ink-soft);
}
</style>
