<template>
  <div class="flex flex-col gap-1" :class="{ 'field-dirty': dirty }">
    <div v-if="inline" class="flex items-center gap-2">
      <slot />
      <label
        :for="inputId"
        class="text-sm text-surface-700 dark:text-surface-200"
      >
        {{ labelText }}
      </label>
    </div>
    <template v-else>
      <label
        :for="inputId"
        class="text-sm font-medium text-surface-700 dark:text-surface-200"
      >
        {{ labelText }}
      </label>
      <slot />
    </template>
    <Message v-if="error" severity="error" size="small" variant="simple">
      {{ error }}
    </Message>
  </div>
</template>

<script setup lang="ts">
// Label + input + validation message, shared by entity forms and list filters.
// The input goes in the default slot and must set `id` (or `input-id`) = inputId.
// `inline` puts the label after the input, for checkboxes and switches.
// `dirty` marks a field changed from its loaded value (see main.css).
const props = defineProps<{
  label: string;
  inputId: string;
  required?: boolean;
  error?: string;
  dirty?: boolean;
  inline?: boolean;
}>();

const labelText = computed(() => props.label + (props.required ? " *" : ""));
</script>
