import type { ServiceInterface, Row } from "~/types/serviceInterface";

interface Pagination {
  total: number;
  per_page: number;
  current_page: number;
  last_page: number;
}

interface ListApiResponse {
  data: Row[];
  pagination: Pagination;
}

export const useList = (service: ServiceInterface) => {
  const { $fetchApi } = useNuxtApp();
  const filtersStore = useFiltersStore();
  const authStore = useAuthStore();

  // Register this model's filters (minus those hidden for the current role)
  const role = authStore.userRole;
  const configs = service.filtersConfig({ role });
  filtersStore.initFilters(
    service.modelName,
    configs.filter((config) => !config.excludedRoles?.includes(role)),
  );

  // Deep links such as `/students?attivo=0` pre-set filters. The params are
  // consumed once and dropped from the URL, so a later manual filter change
  // or a reload doesn't resurrect the stale link values. A hidden filter's
  // param goes too: the same link serves every role, and it never applies.
  const route = useRoute();
  const dropped = [
    ...filtersStore.applyQuery(service.modelName, route.query),
    ...configs
      .filter((config) => config.excludedRoles?.includes(role))
      .map((config) => config.field),
  ];
  if (Object.keys(route.query).some((key) => dropped.includes(key))) {
    const rest = Object.fromEntries(
      Object.entries(route.query).filter(([key]) => !dropped.includes(key)),
    );
    useRouter().replace({ query: rest });
  }

  const list = ref<Row[]>([]);
  const loading = ref(false);
  const error = ref<string | null>(null);
  const pagination = ref<Pagination>({
    total: 0,
    per_page: service.perPage ?? 50,
    current_page: 1,
    last_page: 1,
  });

  const currentPage = ref(1);
  const currentSort = ref(service.sortBy[0]);
  const currentDirection = ref<"ASC" | "DESC">(service.sortBy[1]);
  const limit = ref(service.perPage ?? 50);

  // Tracks active event subscriptions to prevent double-registration
  const activeListeners: Array<{
    event: string;
    handler: (e: unknown) => void;
  }> = [];

  // Only the latest request may write the list: with debounced filters an
  // older, slower response could otherwise overwrite a newer one.
  let lastRequestId = 0;

  const fetchList = async () => {
    const requestId = ++lastRequestId;
    loading.value = true;
    error.value = null;

    try {
      const response = await $fetchApi.get<ListApiResponse>(
        service.endpointApi,
        {
          params: {
            page: currentPage.value,
            sort: currentSort.value,
            direction: currentDirection.value,
            limit: limit.value,
            filters: filtersStore.getAppliedFilters(service.modelName),
          },
        },
      );
      if (requestId !== lastRequestId) return;

      list.value = response.data;
      pagination.value = response.pagination;
    } catch (err: unknown) {
      if (requestId !== lastRequestId) return;
      console.log("fetchList error:", err);
      error.value =
        (err as { error?: string })?.error ?? "Errore nel caricamento dei dati";
    } finally {
      if (requestId === lastRequestId) loading.value = false;
    }
  };

  const setPage = (page: number) => {
    currentPage.value = page;
    fetchList();
  };

  const setLimit = (value: number) => {
    limit.value = value;
    currentPage.value = 1;
    fetchList();
  };

  /** Re-fetches from the first page after a filter change. */
  const applyFilters = () => {
    currentPage.value = 1;
    fetchList();
  };

  const setSort = (field: string, direction?: "ASC" | "DESC") => {
    currentSort.value = field;
    currentDirection.value =
      direction ?? (currentDirection.value === "ASC" ? "DESC" : "ASC");
    currentPage.value = 1;
    fetchList();
  };

  // `Model:refreshList` after CRUD (same page), `Model:filtersApplied` from
  // the filter components (back to page 1)
  const activateEventListener = () => {
    const listeners: Record<string, () => void> = {
      [`${service.modelName}:refreshList`]: fetchList,
      [`${service.modelName}:filtersApplied`]: applyFilters,
    };
    for (const [event, run] of Object.entries(listeners)) {
      if (activeListeners.some((l) => l.event === event)) continue;
      const handler = () => run();
      useListen(event, handler);
      activeListeners.push({ event, handler });
    }
  };

  const deactivateEventListener = () => {
    activeListeners.forEach(({ event, handler }) =>
      useStopListen(event, handler),
    );
    activeListeners.length = 0;
  };

  // TODO: add fetchDelete(id)
  // TODO: add fetchMultiActions(action, ids)
  // TODO: add exportFile(format)

  return {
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
    applyFilters,
    activateEventListener,
    deactivateEventListener,
  };
};
