/**
 * FiltersStore — filter state for every list, keyed by model name.
 *
 * Entity-agnostic: a list registers its filter definitions (from the
 * service's `filtersConfig`) via `initFilters`, filter components write
 * values with `setFilter`, and `useList` reads `getAppliedFilters` to build
 * the request body. Filters live as long as the list page, like page, sort
 * and limit in `useList`: every visit re-registers them and starts from their
 * defaults.
 */
import { defineStore } from "pinia";
import type {
  AppliedFilter,
  FilterConfig,
  FilterRelative,
  FilterType,
  FilterValue,
} from "~/types/serviceInterface";

const DEFAULT_RELATIVE: Record<FilterType, FilterRelative> = {
  text: "contains",
  select: "equals",
  dateRange: "between",
  numberRange: "range",
};

const isFilled = (value: FilterValue): boolean =>
  Array.isArray(value)
    ? value.some((v) => v !== null && v !== "")
    : value !== null && value !== "";

const relativeOf = (config: FilterConfig): FilterRelative =>
  config.defaultRelative ?? DEFAULT_RELATIVE[config.type ?? "text"];

// Copy range defaults so the store never mutates the service config's array.
// The cast: a copy keeps the pair's type, which TS can't follow through a spread
const cloneValue = (value: FilterValue): FilterValue =>
  Array.isArray(value) ? ([...value] as FilterValue) : value;

/** The value a URL param gives a filter, or undefined when it can't take one */
const fromQuery = (
  config: FilterConfig,
  raw: string | null | (string | null)[] | undefined,
): FilterValue | undefined => {
  if (typeof raw !== "string") return undefined;
  const type = config.type ?? "text";
  if (type === "text") return raw;
  if (type !== "select") return undefined;
  // A lookup lists records, maybe not loaded yet: any id, as a number like its options
  if (config.lookup) return /^\d+$/.test(raw) ? Number(raw) : undefined;
  return config.options?.some((option) => option.value === raw)
    ? raw
    : undefined;
};

interface FiltersState {
  configs: Record<string, FilterConfig[]>;
  values: Record<string, Record<string, FilterValue>>;
}

export const useFiltersStore = defineStore("FiltersStore", {
  state: (): FiltersState => ({
    configs: {},
    values: {},
  }),

  getters: {
    getConfigs:
      (state) =>
      (model: string): FilterConfig[] =>
        state.configs[model] ?? [],

    getFilterValue:
      (state) =>
      (model: string, field: string): FilterValue =>
        state.values[model]?.[field] ?? null,

    /** Filters that pass their `applyWhen` check, ready for the API body. */
    getAppliedFilters:
      (state) =>
      (model: string): Record<string, AppliedFilter> => {
        const applied: Record<string, AppliedFilter> = {};
        for (const config of state.configs[model] ?? []) {
          const value = state.values[model]?.[config.field] ?? null;
          const shouldApply = config.applyWhen ?? isFilled;
          if (shouldApply(value)) {
            applied[config.field] = { value, relative: relativeOf(config) };
          }
        }
        return applied;
      },
  },

  actions: {
    /**
     * Registers a model's filters and resets their values to the defaults.
     * Called each time a list mounts, so no visit inherits the filters of a
     * previous one.
     */
    initFilters(model: string, configs: FilterConfig[]) {
      this.configs[model] = configs;
      this.clearFilters(model);
    },

    /**
     * Applies filter values coming from URL query params (e.g. a dashboard
     * link to `/students?attivo=0`) on top of the defaults. Only scalar
     * filters are supported: a select value must be one of its static
     * options, or a record id for a lookup select; anything else is ignored.
     *
     * @returns the query keys that were consumed (empty → nothing changed)
     */
    applyQuery(
      model: string,
      query: Record<string, string | null | (string | null)[]>,
    ): string[] {
      const consumed: string[] = [];
      for (const config of this.configs[model] ?? []) {
        const value = fromQuery(config, query[config.field]);
        if (value === undefined) continue;
        this.setFilter(model, config.field, value);
        consumed.push(config.field);
      }
      return consumed;
    },

    setFilter(model: string, field: string, value: FilterValue) {
      this.values[model] = { ...this.values[model], [field]: value };
    },

    /** Resets every filter of the model to its configured default. */
    clearFilters(model: string) {
      this.values[model] = Object.fromEntries(
        (this.configs[model] ?? []).map((config) => [
          config.field,
          cloneValue(config.default ?? null),
        ]),
      );
    },
  },
});
