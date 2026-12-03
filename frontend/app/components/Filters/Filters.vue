<template>
  <div
    class="mb-4 rounded-border border border-surface-200 dark:border-surface-700 bg-surface-0 dark:bg-surface-900 p-4"
  >
    <!-- Filters: always visible -->
    <div class="flex flex-wrap items-end gap-3">
      <slot />

      <div class="flex gap-2 ml-auto">
        <Button
          v-if="$slots.advanced"
          label="Filtri avanzati"
          icon="pi pi-sliders-h"
          severity="secondary"
          :badge="activeAdvancedCount ? String(activeAdvancedCount) : undefined"
          :outlined="!advancedOpen"
          :aria-expanded="advancedOpen"
          :aria-controls="panelId"
          @click="advancedOpen = !advancedOpen"
        />
        <Button
          label="Reimposta"
          icon="pi pi-filter-slash"
          severity="secondary"
          text
          @click="reset"
        />
      </div>
    </div>

    <!-- Advanced filters: collapsible panel -->
    <div
      v-if="$slots.advanced"
      v-show="advancedOpen"
      :id="panelId"
      class="grid gap-3 mt-4 pt-4 border-t border-surface-200 dark:border-surface-700 sm:grid-cols-2 lg:grid-cols-3"
    >
      <slot name="advanced" />
    </div>
  </div>
</template>

<script setup lang="ts">
// Generic filter bar, wrapped by each entity's FiltersXxx component, which
// decides which filters to show and how (FiltersField or custom inputs):
//   <Filters :model="studentsService.modelName">
//     <FiltersField field="search" />
//     <template #advanced><FiltersField field="data_nascita" /></template>
//   </Filters>
// Filter values live in FiltersStore; useList registers them and re-fetches
// on `Model:filtersApplied`.
const props = defineProps<{ model: string }>();
provide(filtersModelKey, props.model);

const filtersStore = useFiltersStore();
const { reset } = useFilters(props.model);
const panelId = `${props.model}-advanced-filters`;

const activeAdvancedCount = computed(() => {
  const applied = filtersStore.getAppliedFilters(props.model);
  return filtersStore
    .getConfigs(props.model)
    .filter((config) => config.advanced && config.field in applied).length;
});

// Start expanded when advanced filters are already active (e.g. a deep link)
const advancedOpen = ref(activeAdvancedCount.value > 0);
</script>
