<script setup>
import { formatRupiah } from '@/utils/formatRupiah'
defineProps({ fines: { type: Array, default: () => [] } })
const typeLabel = { late: 'Terlambat', damaged: 'Buku rusak', lost: 'Buku hilang' }
</script>

<template>
  <ul class="list-unstyled mb-0">
    <li v-for="f in fines" :key="f.id" class="d-flex justify-content-between border-bottom py-1">
      <span>
        {{ typeLabel[f.type] }}<span v-if="f.type === 'late'"> ({{ f.late_days }} hari)</span>
      </span>
      <span>{{ formatRupiah(f.amount) }}</span>
    </li>
  </ul>
</template>
