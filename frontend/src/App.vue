<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import MemberLayout from '@/layouts/MemberLayout.vue'
import PanelLayout from '@/layouts/PanelLayout.vue'
import ToastHost from '@/components/ToastHost.vue'

const route = useRoute()

const activeLayout = computed(() => {
  const layout = route.meta.layout || 'public'
  if (layout === 'member') return MemberLayout
  if (layout === 'panel') return PanelLayout
  return PublicLayout
})
</script>

<template>
  <ToastHost />
  <component :is="activeLayout">
    <router-view />
  </component>
</template>
