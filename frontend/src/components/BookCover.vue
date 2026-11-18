<script setup>
import { computed } from 'vue'

const props = defineProps({
  book: { type: Object, required: true },
  large: { type: Boolean, default: false },
})

const THEMES = [
  {
    bg: 'linear-gradient(135deg, #1F5C4A 0%, #143D31 100%)',
    accent: '#C9A227',
    icon: 'bi-book-half',
    pattern: 'radial-gradient(circle at 85% 20%, rgba(201, 162, 39, 0.24) 0%, transparent 55%)',
  },
  {
    bg: 'linear-gradient(135deg, #275D98 0%, #1B416B 100%)',
    accent: '#8ECAE6',
    icon: 'bi-mortarboard-fill',
    pattern: 'radial-gradient(circle at 85% 20%, rgba(142, 202, 230, 0.24) 0%, transparent 55%)',
  },
  {
    bg: 'linear-gradient(135deg, #7C4D25 0%, #523217 100%)',
    accent: '#F3D58D',
    icon: 'bi-journal-bookmark-fill',
    pattern: 'radial-gradient(circle at 85% 20%, rgba(243, 213, 141, 0.24) 0%, transparent 55%)',
  },
  {
    bg: 'linear-gradient(135deg, #3D405B 0%, #26283A 100%)',
    accent: '#E07A5F',
    icon: 'bi-bank2',
    pattern: 'radial-gradient(circle at 85% 20%, rgba(224, 122, 95, 0.24) 0%, transparent 55%)',
  },
]

const theme = computed(() => {
  const catId = Number(props.book?.category?.id || props.book?.category_id || 1)
  return THEMES[(catId - 1) % THEMES.length]
})

const initials = computed(() => {
  const title = (props.book?.title || 'OW').trim()
  const words = title.split(/\s+/).filter(Boolean)
  if (words.length >= 2) {
    return words
      .slice(0, 2)
      .map((w) => w.charAt(0))
      .join('')
      .toUpperCase()
  }
  return title.slice(0, 2).toUpperCase()
})
</script>

<template>
  <div
    class="d-flex justify-content-center align-items-center py-3 px-2 rounded"
    style="background-color: #f4efe4"
  >
    <div
      class="position-relative d-flex flex-column justify-content-between text-white overflow-hidden"
      :style="{
        background: theme.bg,
        width: large ? '190px' : '124px',
        height: large ? '265px' : '170px',
        borderRadius: '3px 8px 8px 3px',
        boxShadow:
          'inset 10px 0 14px rgba(0, 0, 0, 0.34), inset -3px 0 0 rgba(255, 255, 255, 0.25), 4px 6px 14px rgba(0, 0, 0, 0.18)',
        borderRight: '4px solid #EFECE2',
      }"
    >
      <div
        class="position-absolute top-0 start-0 w-100 h-100"
        :style="{ background: theme.pattern }"
      ></div>
      <div
        class="position-absolute top-0 bottom-0"
        style="left: 11px; width: 1px; background-color: rgba(255, 255, 255, 0.2)"
      ></div>

      <div
        class="position-relative z-1 pt-2 px-3 d-flex justify-content-between align-items-center"
      >
        <i
          :class="`bi ${theme.icon}`"
          :style="{ color: theme.accent, fontSize: large ? '1.1rem' : '0.85rem' }"
        ></i>
        <span
          class="text-uppercase fw-semibold"
          :style="{
            color: theme.accent,
            fontSize: large ? '0.65rem' : '0.52rem',
            letterSpacing: '0.8px',
          }"
        >
          Omah Wacan
        </span>
      </div>

      <div class="position-relative z-1 px-3 text-center my-auto">
        <div
          class="mx-auto mb-1 d-flex align-items-center justify-content-center rounded-circle"
          :style="{
            width: large ? '68px' : '44px',
            height: large ? '68px' : '44px',
            border: `1.5px solid ${theme.accent}`,
            backgroundColor: 'rgba(255, 255, 255, 0.08)',
            fontSize: large ? '1.5rem' : '1rem',
            fontFamily: 'Georgia, serif',
            letterSpacing: '1px',
          }"
        >
          {{ initials }}
        </div>
        <div
          class="fw-semibold lh-sm"
          :style="{
            fontSize: large ? '0.85rem' : '0.64rem',
            fontFamily: 'Georgia, serif',
            display: '-webkit-box',
            WebkitLineClamp: 2,
            WebkitBoxOrient: 'vertical',
            overflow: 'hidden',
          }"
        >
          {{ book.title }}
        </div>
      </div>

      <div
        class="position-relative z-1 px-2 py-1 text-center text-truncate"
        :style="{
          backgroundColor: 'rgba(0, 0, 0, 0.22)',
          borderTop: `2px solid ${theme.accent}`,
          fontSize: large ? '0.7rem' : '0.55rem',
          opacity: 0.9,
        }"
      >
        {{ book.author }}
      </div>
    </div>
  </div>
</template>
