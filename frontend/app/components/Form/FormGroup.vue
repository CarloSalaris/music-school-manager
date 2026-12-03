<template>
  <div class="flex flex-col gap-1">
    <label
      :for="inputId"
      class="text-sm font-medium text-surface-700 dark:text-surface-200"
    >
      {{ label }}{{ required ? " *" : "" }}
    </label>
    <slot />
    <Message v-if="error" severity="error" size="small" variant="simple">
      {{ error }}
    </Message>
  </div>
</template>

<script setup lang="ts">
// Label + input + validation message, shared by entity forms and list filters.
// The input goes in the default slot and must set `id` (or `input-id`) = inputId.
defineProps<{
  label: string;
  inputId: string;
  required?: boolean;
  error?: string;
}>();
</script>
