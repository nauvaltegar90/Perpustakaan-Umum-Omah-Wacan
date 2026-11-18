<script setup>
import { computed } from 'vue'
import {
  getLoanStatusLabel,
  CONDITION_LABELS,
  FINE_STATUS_LABELS,
  PRINT_STATUS_LABELS,
  MEMBER_STATUS_LABELS,
} from '@/utils/labels'

const props = defineProps({
  type: { type: String, required: true },
  value: { type: String, required: true },
  late: { type: Boolean, default: false },
})

const badgeData = computed(() => {
  if (props.type === 'loan') {
    const label = getLoanStatusLabel(props.value, props.late)
    if (props.value === 'borrowed' && props.late) return { label, color: '#B3392F', bg: '#FBE9E7' }
    if (props.value === 'reserved') return { label, color: '#2F6FB3', bg: '#E6F0FA' }
    if (props.value === 'borrowed') return { label, color: '#2E7D4F', bg: '#E6F4EA' }
    if (props.value === 'returned') return { label, color: '#1F5C4A', bg: '#E3F1EA' }
    return { label, color: '#6B6B66', bg: '#EEEDE8' }
  }
  if (props.type === 'condition') {
    const label = CONDITION_LABELS[props.value] || props.value
    if (props.value === 'good') return { label, color: '#2E7D4F', bg: '#E6F4EA' }
    if (props.value === 'damaged') return { label, color: '#B07A1A', bg: '#FDF3DC' }
    return { label, color: '#B3392F', bg: '#FBE9E7' }
  }
  if (props.type === 'fine') {
    const label = FINE_STATUS_LABELS[props.value] || props.value
    if (props.value === 'paid') return { label, color: '#2E7D4F', bg: '#E6F4EA' }
    if (props.value === 'unpaid') return { label, color: '#B3392F', bg: '#FBE9E7' }
    return { label, color: '#6B6B66', bg: '#EEEDE8' }
  }
  if (props.type === 'print') {
    const label = PRINT_STATUS_LABELS[props.value] || props.value
    return props.value === 'out_of_print'
      ? { label, color: '#6B6B66', bg: '#EEEDE8' }
      : { label, color: '#2B2B28', bg: 'transparent' }
  }
  if (props.type === 'member') {
    const label = MEMBER_STATUS_LABELS[props.value] || props.value
    return props.value === 'active'
      ? { label, color: '#2E7D4F', bg: '#E6F4EA' }
      : { label, color: '#6B6B66', bg: '#EEEDE8' }
  }
  return { label: props.value, color: '#2B2B28', bg: '#EEEDE8' }
})
</script>

<template>
  <span
    class="badge fw-medium px-2 py-1"
    :style="{ color: badgeData.color, backgroundColor: badgeData.bg, borderRadius: '6px' }"
  >
    {{ badgeData.label }}
  </span>
</template>
