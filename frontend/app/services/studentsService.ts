/**
 * studentsService — service definition for the Students entity.
 *
 * Implements ServiceInterface to define:
 * - API endpoint
 * - List columns (what appears in the data table)
 * - Filters (how the list can be filtered)
 * - Fields (form structure, defaults, dirty tracking)
 *
 * This file is consumed by:
 * - <ListIndex :service="studentsService"> → list page (via useList)
 * - useForm(studentsService) → CRUD form with dirty tracking (via useModal)
 */
import type { ServiceInterface } from "~/types/serviceInterface";

const studentsService: ServiceInterface = {
  endpointApi: "/students",
  modelName: "Students",

  listConfig: {
    title: "Allievi",
    itemLabel: "allievo",
    columns: [
      {
        label: "Nome",
        field: "nome",
        sortable: true,
      },
      {
        label: "Cognome",
        field: "cognome",
        sortable: true,
      },
      {
        label: "Età",
        field: "eta",
        sortable: true,
      },
      // Not sortable: the cell may show the referente's contact instead
      {
        label: "Email",
        field: "email",
      },
      {
        label: "Telefono",
        field: "telefono",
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

  // Laid out by components/Filters/FiltersStudents.vue
  filtersConfig: (_user) => [
    {
      // Virtual field: the backend matches every word against nome/cognome
      field: "search",
      label: "Cerca per nome o cognome",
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
      // default: "1",
    },
    {
      field: "is_minorenne",
      label: "Età",
      type: "select",
      options: [
        {
          label: "Under 18",
          value: "1",
        },
        {
          label: "18+",
          value: "0",
        },
      ],
      advanced: true,
    },
    {
      // Years, both ends included; students without a birth date never match
      field: "eta",
      label: "Fascia d'età",
      type: "numberRange",
      default: [null, null],
      advanced: true,
    },
    {
      field: "iscrizione_attiva",
      label: "Iscrizione attiva",
      type: "select",
      options: [
        {
          label: "Sì",
          value: "1",
        },
        {
          label: "No",
          value: "0",
        },
      ],
      advanced: true,
      // An insegnante's students all have one, with them
      excludedRoles: ["insegnante"],
    },
    {
      field: "contatto_referente",
      label: "Contattare il referente",
      type: "select",
      options: [
        {
          label: "Sì",
          value: "1",
        },
        {
          label: "No",
          value: "0",
        },
      ],
      advanced: true,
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
    { name: "data_nascita" },
    { name: "codice_fiscale" },
    { name: "indirizzo" },
    { name: "citta" },
    { name: "cap" },
    { name: "referente_nome" },
    { name: "referente_cognome" },
    { name: "referente_relazione" },
    { name: "referente_telefono" },
    { name: "referente_email" },
    {
      name: "contatto_referente",
      default: false,
    },
    {
      name: "attivo",
      default: true,
    },
    { name: "note" },
  ],
};

export default studentsService;
