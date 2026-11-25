<script setup>
import { computed } from 'vue'
import { maps } from '@/utils/labels'

const props = defineProps({
  type: { type: String, required: true }, // loan | condition | fine | print | role | active
  value: { type: String, required: true },
})
const def = computed(() => maps[props.type]?.[props.value])
</script>

<template>
  <span
    v-if="def"
    class="badge rounded-pill fw-semibold"
    :style="{ color: def.color, backgroundColor: def.bg }"
    >{{ def.label }}</span
  >
</template>
