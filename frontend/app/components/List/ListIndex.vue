<template>
  <div class="max-w-6xl mx-auto">
    <div class="flex items-center justify-between mb-6">
      <h1 class="text-2xl font-bold text-surface-900 dark:text-surface-0">
        {{ listConfig.title }}
      </h1>
      <Button
        v-if="canAdd"
        :label="`Aggiungi ${listConfig.itemLabel}`"
        icon="pi pi-plus"
        @click="emit('add')"
      />
    </div>

    <!-- Outside the loading/error states so inputs keep focus while fetching -->
    <slot name="filters" />

    <Message v-if="error" severity="error">{{ error }}</Message>

    <template v-else>
      <p class="text-sm text-muted-color mb-3">
        Risultati: {{ pagination.total }}
      </p>
      <DataTable
        :value="list"
        lazy
        paginator
        :rows="pagination.per_page"
        :first="(pagination.current_page - 1) * pagination.per_page"
        :total-records="pagination.total"
        :sort-field="currentSort"
        :sort-order="currentDirection === 'ASC' ? 1 : -1"
        row-hover
        selection-mode="single"
        :rows-per-page-options="[10, 25, 50]"
        :row-group-mode="groupBy ? 'rowspan' : undefined"
        :group-rows-by="groupBy"
        :loading="loading"
        paginator-template="CurrentPageReport FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown"
        current-page-report-template="Visualizzazione {first}-{last} di {totalRecords}"
        @page="onPage"
        @sort="onSort"
        @row-select="emit('row-click', $event.data)"
      >
        <template #empty>
          <p class="text-muted-color py-4 text-center">
            Nessun risultato corrisponde ai filtri selezionati
          </p>
        </template>
        <Column
          v-for="column in listConfig.columns"
          :key="column.field"
          :field="column.field"
          :header="column.label"
          :sortable="column.sortable"
          :header-class="column.headerClass"
          :body-class="column.bodyClass"
          :body-style="column.align && { textAlign: column.align }"
          :pt="
            column.align && {
              columnHeaderContent: {
                style: { justifyContent: JUSTIFY[column.align] },
              },
            }
          "
        >
          <!-- The page renders this column's cells: <template #cell-eta="{ row }"> -->
          <template v-if="$slots[`cell-${column.field}`]" #body="{ data }">
            <slot :name="`cell-${column.field}`" :row="data" />
          </template>
          <template v-else-if="column.formatter === 'boolean'" #body="{ data }">
            <i
              role="img"
              :aria-label="data[column.field] ? 'Sì' : 'No'"
              :class="
                data[column.field]
                  ? 'pi pi-check text-green-500'
                  : 'pi pi-times text-red-500'
              "
            />
          </template>
          <!-- DataTable ignores a click on a button, so the row isn't selected too -->
          <template v-else-if="column.link" #body="{ data }">
            <button
              type="button"
              class="text-left text-primary hover:underline focus-visible:outline-2 focus-visible:outline-primary rounded-sm cursor-pointer"
              @click="emit('cell-click', { field: column.field, row: data })"
            >
              {{ column.format ? column.format(data) : data[column.field] }}
            </button>
          </template>
          <template v-else-if="column.format" #body="{ data }">
            {{ column.format(data) }}
          </template>
        </Column>
      </DataTable>
    </template>
  </div>
</template>

<script setup lang="ts">
import type {
  DataTablePageEvent,
  DataTableSortEvent,
} from "primevue/datatable";
import type { Row, ServiceInterface } from "~/types/serviceInterface";

// Generic list page: header, server-paged table and the entity's filters
// (#filters slot). Add/edit is up to the page: open a modal or navigate.
//   <ListIndex :service="studentsService" @add="onAdd" @row-click="onEdit">
//     <template #filters><FiltersStudents /></template>
//   </ListIndex>
const props = withDefaults(
  defineProps<{
    service: ServiceInterface;
    // Hide "Aggiungi" from a role that can't create: authStore.can("x.create")
    canAdd?: boolean;
  }>(),
  { canAdd: true },
);
const emit = defineEmits<{
  add: [];
  "row-click": [row: Row];
  // A `link` column's cell was clicked instead of its row
  "cell-click": [payload: { field: string; row: Row }];
}>();

// The header content is a flex row, so it aligns with justify-content
const JUSTIFY = { center: "center", right: "flex-end" } as const;

const listConfig = props.service.listConfig;

const {
  list,
  loading,
  error,
  pagination,
  currentSort,
  currentDirection,
  fetchList,
  setPage,
  setLimit,
  setSort,
  activateEventListener,
  deactivateEventListener,
} = useList(props.service);

// Rows of one record (e.g. a student's enrollments) share its cell only while
// the list is sorted by it: in any other order they aren't next to each other
const groupBy = computed(() =>
  listConfig.groupBy && currentSort.value === listConfig.groupBy
    ? listConfig.groupBy
    : undefined,
);

// DataTable is lazy: paging and sorting are delegated to the server via useList
function onPage(event: DataTablePageEvent) {
  if (event.rows !== pagination.value.per_page) {
    setLimit(event.rows);
  } else {
    setPage(event.page + 1);
  }
}

function onSort(event: DataTableSortEvent) {
  setSort(event.sortField as string, event.sortOrder === 1 ? "ASC" : "DESC");
}

onMounted(() => {
  activateEventListener();
  fetchList();
});

onBeforeUnmount(() => {
  deactivateEventListener();
});
</script>
