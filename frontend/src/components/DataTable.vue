<script setup>
import LoadingSpinner from './LoadingSpinner.vue'
import AlertMessage from './AlertMessage.vue'
import EmptyState from './EmptyState.vue'

// columns: [{ key, label, class }]; slot "cell-<key>" (row), slot "actions" (row)
defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, required: true },
  loading: Boolean,
  error: { type: String, default: '' },
  emptyText: { type: String, default: 'Belum ada data.' },
  hasActions: Boolean,
})
defineEmits(['retry'])
</script>

<template>
  <LoadingSpinner v-if="loading && !rows.length" />
  <AlertMessage v-else-if="error" :message="error" retry @retry="$emit('retry')" />
  <EmptyState v-else-if="!rows.length" :message="emptyText" />
  <div v-else>
    <table class="table align-middle ow-table bg-white">
      <thead>
        <tr>
          <th v-for="c in columns" :key="c.key" :class="c.class">{{ c.label }}</th>
          <th v-if="hasActions"></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in rows" :key="row.id">
          <td v-for="c in columns" :key="c.key" :data-label="c.label" :class="c.class">
            <slot :name="`cell-${c.key}`" :row="row">{{ row[c.key] }}</slot>
          </td>
          <td v-if="hasActions" class="ow-actions text-end">
            <slot name="actions" :row="row" />
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
