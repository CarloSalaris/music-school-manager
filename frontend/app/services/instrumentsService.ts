/**
 * instrumentsService — service definition for the Instruments entity
 * (the instruments the school teaches).
 */
import type { ServiceInterface } from "~/types/serviceInterface";

const instrumentsService: ServiceInterface = {
  endpointApi: "/instruments",
  modelName: "Instruments",

  listConfig: {
    title: "Strumenti",
    itemLabel: "strumento",
    columns: [
      {
        label: "Nome",
        field: "nome",
        sortable: true,
      },
      {
        label: "Attivo",
        field: "attivo",
        sortable: true,
        formatter: "boolean",
        align: "center",
      },
    ],
  },

  // Laid out by components/Filters/FiltersInstruments.vue
  filtersConfig: (_user) => [
    {
      field: "search",
      label: "Cerca per nome",
      type: "text",
    },
    {
      field: "attivo",
      label: "Stato",
      type: "select",
      options: [
        {
          label: "Attivi",
          value: "1",
        },
        {
          label: "Non attivi",
          value: "0",
        },
      ],
    },
  ],

  sortBy: ["nome", "ASC"],
  perPage: 50,

  fields: [
    {
      name: "id",
      ignore: true,
    },
    { name: "nome" },
    {
      name: "attivo",
      default: true,
    },
  ],
};

export default instrumentsService;
