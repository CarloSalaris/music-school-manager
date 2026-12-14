/**
 * teachersService — service definition for the Teachers entity.
 */
import type { Row, ServiceInterface } from "~/types/serviceInterface";

const teachersService: ServiceInterface = {
  endpointApi: "/teachers",
  modelName: "Teachers",

  listConfig: {
    title: "Insegnanti",
    itemLabel: "insegnante",
    columns: [
      {
        label: "Cognome",
        field: "cognome",
        sortable: true,
      },
      {
        label: "Nome",
        field: "nome",
        sortable: true,
      },
      {
        label: "Strumenti",
        field: "instruments",
        // The API sends them sorted by name
        format: (row: Row) =>
          (row.instruments as { nome: string }[])
            .map((instrument) => instrument.nome)
            .join(", "),
      },
      {
        label: "Email",
        field: "email",
        sortable: true,
      },
      {
        label: "Telefono",
        field: "telefono",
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

  // Laid out by components/Filters/FiltersTeachers.vue
  filtersConfig: (_user) => [
    {
      // Virtual field: the backend matches every word against nome/cognome
      field: "search",
      label: "Cerca per nome o cognome",
      type: "text",
    },
    {
      // Teachers of one instrument
      field: "instrument",
      label: "Strumento",
      type: "select",
      lookup: "instruments",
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

  sortBy: ["cognome", "ASC"],
  perPage: 50,

  fields: [
    {
      name: "id",
      ignore: true,
    },
    { name: "nome" },
    { name: "cognome" },
    { name: "email" },
    { name: "telefono" },
    {
      name: "instrument_ids",
      default: [],
    },
    {
      name: "attivo",
      default: true,
    },
    { name: "note" },
  ],
};

export default teachersService;
