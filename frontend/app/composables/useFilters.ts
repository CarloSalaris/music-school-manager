import type { InjectionKey } from "vue";
import debounce from "lodash-es/debounce";
import type { FilterConfig, FilterValue } from "~/types/serviceInterface";

const TYPING_DEBOUNCE_MS = 400;

/** Model name provided by <Filters> to the FiltersField inside it. */
export const filtersModelKey: InjectionKey<string> = Symbol("filtersModel");

/**
 * Reads and writes one list's filter values (FiltersStore, keyed by model)
 * and asks the list to re-fetch through the event bus: `Model:filtersApplied`,
 * handled by useList. Used by Filters, FiltersField and any custom input in
 * an entity's FiltersXxx component.
 */
export const useFilters = (model: string) => {
  const filtersStore = useFiltersStore();

  const apply = () => sendEvent(`${model}:filtersApplied`);
  const applyDebounced = debounce(apply, TYPING_DEBOUNCE_MS);
  onBeforeUnmount(() => applyDebounced.cancel());

  const getConfig = (field: string): FilterConfig | undefined =>
    filtersStore.getConfigs(model).find((config) => config.field === field);

  const getValue = (field: string): FilterValue =>
    filtersStore.getFilterValue(model, field);

  /** Sets a value and re-fetches: debounced while typing, at once otherwise. */
  function setValue(
    field: string,
    value: FilterValue,
    { debounced = false } = {},
  ) {
    filtersStore.setFilter(model, field, value);
    if (debounced) {
      applyDebounced();
    } else {
      applyDebounced.cancel(); // this fetch already includes the pending value
      apply();
    }
  }

  /** Back to every filter's default value, then re-fetch. */
  function reset() {
    applyDebounced.cancel();
    filtersStore.clearFilters(model);
    apply();
  }

  return { getConfig, getValue, setValue, reset };
};
