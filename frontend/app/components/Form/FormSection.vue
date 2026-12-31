<template>
  <!-- <details>, not a toggle button: a read-only modal disables buttons -->
  <details
    class="group"
    :aria-labelledby="titleId"
    :open="open"
    @toggle="open = ($event.target as HTMLDetailsElement).open"
  >
    <summary
      :id="titleId"
      class="flex items-center gap-2 w-fit cursor-pointer text-sm font-semibold text-muted-color"
    >
      {{ title }}
      <Badge
        v-if="!open && count !== undefined"
        :value="count"
        size="small"
        :severity="count ? undefined : 'secondary'"
      />
      <i
        class="pi pi-chevron-down text-xs transition-transform group-open:rotate-180"
        aria-hidden="true"
      />
    </summary>
    <div class="flex flex-col gap-4 mt-4">
      <slot />
    </div>
  </details>
</template>

<script setup lang="ts">
// A titled part of a form that opens and closes from its title. Starts open;
// v-model:open lets the form decide, e.g. to show a validation error inside.
// `count`: how many items it holds, shown while it's closed.
defineProps<{ title: string; count?: number }>();
const open = defineModel<boolean>("open", { default: true });
const titleId = useId();
</script>
