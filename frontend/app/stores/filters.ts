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
  FilterPreset,
  FilterRelative,
  FilterType,
  FilterValue,
} from "~/types/serviceInterface";

const DEFAULT_RELATIVE: Record<FilterType, FilterRelative> = {
  text: "contains",
  select: "equals",
  dateRange: "between",
};

const isFilled = (value: FilterValue): boolean =>
  Array.isArray(value)
    ? value.some((v) => v !== null && v !== "")
    : value !== null && value !== "";

const relativeOf = (config: FilterConfig): FilterRelative =>
  config.defaultRelative ?? DEFAULT_RELATIVE[config.type ?? "text"];

// Copy range defaults so the store never mutates the service config's array.
const cloneValue = (value: FilterValue): FilterValue =>
  Array.isArray(value) ? [value[0], value[1]] : value;

interface FiltersState {
  configs: Record<string, FilterConfig[]>;
  values: Record<string, Record<string, FilterValue>>;
  presets: Record<string, FilterPreset[]>;
}

export const useFiltersStore = defineStore("FiltersStore", {
  state: (): FiltersState => ({
    configs: {},
    values: {},
    presets: {},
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

    getPresets:
      (state) =>
      (model: string): FilterPreset[] =>
        state.presets[model] ?? [],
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
     * filters are supported, and a select value must be one of its static
     * options; anything else is ignored.
     *
     * @returns the query keys that were consumed (empty → nothing changed)
     */
    applyQuery(
      model: string,
      query: Record<string, string | null | (string | null)[]>,
    ): string[] {
      const matches = (this.configs[model] ?? []).filter((config) => {
        const raw = query[config.field];
        if (typeof raw !== "string" || config.type === "dateRange") return false;
        return (
          config.type !== "select" ||
          !config.options ||
          config.options.some((option) => option.value === raw)
        );
      });

      for (const config of matches) {
        this.setFilter(model, config.field, query[config.field] as string);
      }
      return matches.map((config) => config.field);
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

    setPresets(model: string, presets: FilterPreset[]) {
      this.presets[model] = presets;
    },
  },
});
