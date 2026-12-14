/**
 * enrollmentsService — service definition for the Enrollments entity: a
 * student studying one instrument with one teacher.
 */
import type { Row, ServiceInterface } from "~/types/serviceInterface";
import { parseIsoDate, toIsoDate } from "~/utils/dates";

type Person = { nome: string; cognome: string };

const fullName = (person: unknown) => {
  const { nome, cognome } = person as Person;
  return `${cognome} ${nome}`;
};

const enrollmentsService: ServiceInterface = {
  endpointApi: "/enrollments",
  modelName: "Enrollments",

  listConfig: {
    title: "Iscrizioni",
    itemLabel: "iscrizione",
    columns: [
      {
        label: "Allievo",
        field: "student",
        sortable: true,
        // Opens the student (with the parents' contacts) over the list
        link: true,
        format: (row: Row) => fullName(row.student),
      },
      {
        label: "Strumento",
        field: "instrument",
        sortable: true,
        format: (row: Row) => (row.instrument as { nome: string }).nome,
      },
      {
        label: "Insegnante",
        field: "teacher",
        sortable: true,
        format: (row: Row) => fullName(row.teacher),
      },
      {
        label: "Inizio",
        field: "data_inizio",
        sortable: true,
        format: (row: Row) =>
          parseIsoDate(row.data_inizio as string)?.toLocaleDateString(
            "it-IT",
          ) ?? "",
      },
      {
        label: "Attiva",
        field: "attivo",
        sortable: true,
        formatter: "boolean",
        align: "center",
      },
    ],
  },

  // Laid out by components/Filters/FiltersEnrollments.vue
  filtersConfig: (_user) => [
    {
      // Virtual field: the backend matches every word against the student's name
      field: "search",
      label: "Cerca per allievo",
      type: "text",
    },
    {
      field: "instrument",
      label: "Strumento",
      type: "select",
      lookup: "instruments",
    },
    {
      field: "teacher",
      label: "Insegnante",
      type: "select",
      lookup: "teachers",
      // An insegnante sees only their own
      excludedRoles: ["insegnante"],
    },
    {
      field: "attivo",
      label: "Stato",
      type: "select",
      // An insegnante sees only active ones
      excludedRoles: ["insegnante"],
      options: [
        {
          label: "Attive",
          value: "1",
        },
        {
          label: "Concluse",
          value: "0",
        },
      ],
    },
  ],

  sortBy: ["data_inizio", "DESC"],
  perPage: 50,

  fields: [
    {
      name: "id",
      ignore: true,
    },
    {
      name: "student_id",
      default: null,
    },
    {
      name: "instrument_id",
      default: null,
    },
    {
      name: "teacher_id",
      default: null,
    },
    {
      // Today, as of when the app was loaded
      name: "data_inizio",
      default: toIsoDate(new Date()),
    },
    {
      name: "attivo",
      default: true,
    },
    { name: "note" },
  ],
};

export default enrollmentsService;
