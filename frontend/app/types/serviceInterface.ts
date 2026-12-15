/**
 * ServiceInterface — the contract that every entity service must implement.
 *
 * This is the backbone of the application architecture. The composables
 * `useList` and `useForm` consume this contract to provide:
 * - Paginated lists with sort, filter, column rendering
 * - CRUD forms with defaults, dirty tracking, prefill from query params
 * - Event-based refresh between components
 *
 * Each entity (Students, Teachers, Instruments...) creates a concrete service
 * that satisfies this interface. The composables don't know which entity
 * they're working with — they only know the contract.
 */

// ---------------------------------------------------------------------------
// Row — generic record type for list items returned by the API
// ---------------------------------------------------------------------------

/** A single row from the API list response. Shape depends on the entity. */
export type Row = Record<string, unknown>;

// ---------------------------------------------------------------------------
// Fields — define form structure, defaults, and submit behavior
// ---------------------------------------------------------------------------

/** Realistic types for field defaults. */
export type FieldDefault = string | number | boolean | null | unknown[];

export interface FieldConfig {
  /** Field name — must match the API payload key */
  name: string;

  /** Default value for new records. If omitted, defaults to "" */
  default?: FieldDefault;

  /** Nested fields (e.g. for address sub-object) */
  fields?: FieldConfig[];

  /**
   * If true, this field is excluded from dirty tracking.
   * Useful for computed/display-only fields.
   */
  ignore?: boolean;

  /**
   * If true, allows this field to be pre-filled from query params.
   * URL: /students/add?prefill_department_id=3
   */
  allowPrefill?: boolean;
}

// ---------------------------------------------------------------------------
// List columns — rendered by List/ListIndex.vue
// ---------------------------------------------------------------------------

export interface ListColumn {
  /** Display label in the table header */
  label: string;

  /**
   * Row field shown in the cell (also the sort key). A page that needs more
   * than text renders the cell itself through ListIndex's `cell-<field>` slot
   */
  field: string;

  /** Server-side sort; the field must be in the controller's `sortable()` */
  sortable?: boolean;

  /** Named formatter: "boolean" → check/cross icon */
  formatter?: "boolean";

  /**
   * Text of the cell, computed from the row: for values that aren't a plain
   * field (e.g. the names of a relation). Not with `formatter`
   */
  format?: (row: Row) => string;

  /**
   * The cell's text is a button that emits ListIndex's `cell-click` instead of
   * the row's: the page opens what it points to (e.g. the enrollment's student)
   */
  link?: boolean;

  /** Aligns header and cells together */
  align?: "center" | "right";

  /** Extra classes on the header cell (<th>) */
  headerClass?: string;

  /** Extra classes on the body cells (<td>) */
  bodyClass?: string;
}

// TODO: list features to add together with the first entity that needs them:
// - quick filters (button groups next to the title that set one filter, e.g. Tutti / Attivi / Non attivi)
// - saved filter presets (named sets of filter values, per user)
// - row actions (icon buttons per row, e.g. duplicate, cancel)
// - multi-actions on selected rows (selection column + bulk endpoint)
// - export (CSV/XLSX via useList)
// - per-column extras: copy to clipboard, filter by cell value, conditional row classes

// ---------------------------------------------------------------------------
// Filters — define available filters for the list
// ---------------------------------------------------------------------------

/**
 * Filter input type — drives both the rendered widget and the default operator.
 * - "text": free text input (debounced)
 * - "select": single choice from `options`, or from a `lookup`
 * - "dateRange": [from, to] pair of "YYYY-MM-DD" strings, either end optional
 * - "numberRange": [min, max] pair of whole numbers (0-999), either end optional
 */
export type FilterType = "text" | "select" | "dateRange" | "numberRange";

/** Comparison operators understood by the backend list filtering. */
export type FilterRelative = "contains" | "equals" | "between" | "range";

/**
 * Value held by a filter: scalar for text/select (a lookup id is a number),
 * [from, to] for dateRange, [min, max] for numberRange.
 */
export type FilterValue =
  | string
  | number
  | null
  | [string | null, string | null]
  | [number | null, number | null];

/** A static choice for select-type filters. */
export interface FilterOption {
  label: string;
  value: string;
}

/** A choice loaded from the API by LookupStore (`GET /lookups`). */
export interface LookupOption {
  value: string | number;
  label: string;
  /** Listed, so a record that has it shows it, but not offered as a new choice */
  disabled?: boolean;
  /** Extra data of a lookup, e.g. a teacher's `instrument_ids` */
  [extra: string]: unknown;
}

/** A filter as sent to the API in the list request body. */
export interface AppliedFilter {
  value: FilterValue;
  relative: FilterRelative;
}

export interface FilterConfig {
  /** Field name sent to the API */
  field: string;

  /** Display label */
  label?: string;

  /** Default filter value. Defaults to null (no filter) */
  default?: FilterValue;

  /**
   * Comparison operator sent with the value.
   * Defaults by type: text → "contains", select → "equals",
   * dateRange → "between", numberRange → "range"
   */
  defaultRelative?: FilterRelative;

  /** Filter input type. Defaults to "text" */
  type?: FilterType;

  /** Static choices for select-type filters */
  options?: FilterOption[];

  /**
   * Choices of a select-type filter loaded from the API (LookupStore), in place
   * of `options`: the lookup name, e.g. "instruments". Not settable from the URL
   */
  lookup?: string;

  /**
   * Narrows a lookup select's choices by the other filters, e.g. the teachers
   * of the chosen instrument. `valueOf(field)` reads another filter's value.
   * The chosen option always stays listed, so a value never vanishes
   */
  optionsFilter?: (
    option: LookupOption,
    valueOf: (field: string) => FilterValue,
  ) => boolean;

  /** Roles that should NOT see this filter */
  excludedRoles?: string[];

  /**
   * Marks a filter that the entity's FiltersXxx component places in the
   * collapsible advanced panel: counted by the panel's badge and opens it when active
   */
  advanced?: boolean;

  /**
   * Custom function to decide if the filter value should be applied.
   * Defaults to: non-empty scalar, or a range with at least one end set
   */
  applyWhen?: (value: FilterValue) => boolean;
}

/**
 * Filters can depend on the current user's role.
 * Example: admin sees all filters, agent sees only their own.
 */
export type FiltersConfigFn = (user: { role: string }) => FilterConfig[];

// ---------------------------------------------------------------------------
// ServiceInterface — the main contract
// ---------------------------------------------------------------------------

export interface ServiceInterface {
  /** API endpoint base path (e.g. "/students") */
  endpointApi: string;

  /**
   * Model name used for the event bus naming convention ("Students:refreshList")
   * and as the key of the model's filters in FiltersStore.
   */
  modelName: string;

  /** List/table configuration, rendered by ListIndex */
  listConfig: {
    /** Page title displayed above the table (plural, e.g. "Allievi") */
    title: string;

    /** Singular, lowercase item name for buttons and modal titles (e.g. "allievo") */
    itemLabel: string;

    /** Column definitions */
    columns: ListColumn[];

    /**
     * A column's field (a plain value, e.g. "student_id", not an object):
     * while the list is sorted by it, adjacent rows with the same value share
     * that column's cell. In any other order the list stays flat
     */
    groupBy?: string;
  };

  /** Filter definitions — function receives current user */
  filtersConfig: FiltersConfigFn;

  /** Default sort: [field, direction] */
  sortBy: [string, "ASC" | "DESC"];

  /** Items per page. Defaults to 50 in useList */
  perPage?: number;

  /** Field definitions — used by useForm for init, dirty tracking, submit */
  fields: FieldConfig[];
}
