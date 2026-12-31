<template>
  <div class="flex w-full items-center justify-between gap-2">
    <!-- Inline, not flex: align-middle centers the dot on the text itself -->
    <div>
      <span :id="titleId" class="p-dialog-title">{{ title }}</span>
      <span
        v-if="modalStore.hasDirtyFields"
        v-tooltip.bottom="'Campi modificati'"
        role="img"
        aria-label="Campi modificati"
        class="ms-2 mb-1 inline-block size-2.5 rounded-full bg-(--dirty-color) align-middle"
      />
    </div>
    <!-- Read-only: no field to focus, and the focus must leave the page behind -->
    <Button
      :autofocus="modalStore.readonly"
      icon="pi pi-times"
      severity="secondary"
      text
      rounded
      aria-label="Chiudi"
      @click="emit('close')"
    />
  </div>
</template>

<script setup lang="ts">
// GlobalModal's header, rendered by useModal through DynamicDialog's header
// template. It replaces the dialog's own X so closing can ask before losing
// unsaved changes. The title keeps the id the dialog's aria-labelledby uses.
defineProps<{ title: string; titleId: string }>();
const emit = defineEmits<{ close: [] }>();
const modalStore = useModalStore();
</script>
