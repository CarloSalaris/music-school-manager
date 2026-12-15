<template>
  <!-- No config: the filter is hidden for the current role (excludedRoles) -->
  <FormGroup v-if="config" :label="config.label" :input-id="inputId">
    <IconField v-if="type === 'text'">
      <InputIcon class="pi pi-search" />
      <InputText
        :id="inputId"
        :model-value="value ?? ''"
        class="w-full"
        @update:model-value="setValue(field, $event, { debounced: true })"
      />
    </IconField>

    <!-- The label's `for` can't name Select's combobox (a span): name it here -->
    <Select
      v-else-if="type === 'select'"
      :input-id="inputId"
      :aria-label="config.label"
      :model-value="value"
      :options="options"
      option-label="label"
      option-value="value"
      placeholder="Tutti"
      show-clear
      class="w-full"
      @update:model-value="setValue(field, $event ?? null)"
    />

    <div v-else-if="type === 'dateRange'" class="flex gap-2">
      <DatePicker
        :input-id="inputId"
        :model-value="parseIsoDate(range[0])"
        :max-date="parseIsoDate(range[1]) ?? undefined"
        placeholder="Dal"
        date-format="dd/mm/yy"
        show-icon
        show-button-bar
        fluid
        @update:model-value="setRangeEnd(0, toIsoDate($event))"
      />
      <DatePicker
        :model-value="parseIsoDate(range[1])"
        :min-date="parseIsoDate(range[0]) ?? undefined"
        :aria-label="`${config.label} (fino al)`"
        placeholder="Al"
        date-format="dd/mm/yy"
        show-icon
        show-button-bar
        fluid
        @update:model-value="setRangeEnd(1, toIsoDate($event))"
      />
    </div>

    <!-- InputNumber updates its model on blur: follow the typing through @input -->
    <div v-else-if="type === 'numberRange'" class="flex gap-2">
      <InputNumber
        :input-id="inputId"
        :model-value="range[0]"
        :min="0"
        :max="999"
        :use-grouping="false"
        placeholder="Da"
        fluid
        @input="setRangeEnd(0, $event.value, { debounced: true })"
      />
      <InputNumber
        :model-value="range[1]"
        :min="0"
        :max="999"
        :use-grouping="false"
        :aria-label="`${config.label} (fino a)`"
        placeholder="A"
        fluid
        @input="setRangeEnd(1, $event.value, { debounced: true })"
      />
    </div>
  </FormGroup>
</template>

<script setup>
// Ready-made input for one filter, picked by field name inside <Filters>:
//   <FiltersField field="search" />
// The widget follows the filter's `type` in service.filtersConfig; the value
// lives in FiltersStore. For anything custom, use useFilters() directly.
const props = defineProps({
  field: { type: String, required: true },
});

const model = inject(filtersModelKey);
const { getConfig, getValue, setValue } = useFilters(model);

const config = computed(() => getConfig(props.field));
const value = computed(() => getValue(props.field));

// A select can list records (e.g. instruments) instead of static options
const lookupStore = useLookupStore();
if (config.value?.lookup) lookupStore.load([config.value.lookup]);
// Narrowed by the other filters when the config says how (optionsFilter);
// the chosen option stays listed, so the select never loses its value
const options = computed(() => {
  const { lookup, options: staticOptions, optionsFilter } = config.value ?? {};
  const all = lookup ? lookupStore.options(lookup) : (staticOptions ?? []);
  if (!optionsFilter) return all;
  return all.filter(
    (option) => option.value === value.value || optionsFilter(option, getValue),
  );
});
const type = computed(() => config.value?.type ?? "text");
const inputId = `filter-${model}-${props.field}`;
const range = computed(() =>
  Array.isArray(value.value) ? value.value : [null, null],
);

// One end of a range: a date as a local "YYYY-MM-DD" string (see utils/dates),
// a number as it is
function setRangeEnd(index, end, options) {
  const next = [...range.value];
  next[index] = end;
  setValue(props.field, next, options);
}
</script>
