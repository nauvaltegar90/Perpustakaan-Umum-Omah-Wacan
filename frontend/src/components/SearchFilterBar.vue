<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Cari…' },
})
defineEmits(['update:modelValue'])
</script>

<template>
  <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <div class="input-group" style="max-width: 360px">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input
        type="search"
        class="form-control"
        :value="modelValue"
        :placeholder="placeholder"
        @input="$emit('update:modelValue', $event.target.value)"
      />
    </div>
    <slot />
  </div>
</template>
