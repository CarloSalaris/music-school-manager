/**
 * usersService — service definition for the Users entity (accounts).
 * Admins only: the API answers 403 to everyone else.
 */
import { roleOptions } from "~/config/roles";
import type { ServiceInterface } from "~/types/serviceInterface";

const usersService: ServiceInterface = {
  endpointApi: "/users",
  modelName: "Users",

  listConfig: {
    title: "Utenti",
    itemLabel: "utente",
    columns: [
      {
        label: "Nome",
        field: "name",
        sortable: true,
      },
      {
        label: "Email",
        field: "email",
        sortable: true,
      },
      {
        label: "Ruolo",
        field: "role",
        sortable: true,
        // The API sends the value ("segreteria"): shown capitalized
        bodyClass: "capitalize",
      },
    ],
  },

  // Laid out by components/Filters/FiltersUsers.vue
  filtersConfig: (_user) => [
    {
      // Virtual field: the backend matches every word against name/email
      field: "search",
      label: "Cerca per nome o email",
      type: "text",
    },
    {
      field: "role",
      label: "Ruolo",
      type: "select",
      options: roleOptions,
    },
  ],

  sortBy: ["name", "ASC"],
  perPage: 50,

  fields: [
    {
      name: "id",
      ignore: true,
    },
    { name: "name" },
    { name: "email" },
    {
      // The role with the fewest permissions
      name: "role",
      default: "insegnante",
    },
    // Never loaded: empty when editing means "keep the current one"
    { name: "password" },
    { name: "password_confirmation" },
    // Only asked of whoever edits their own email or password (the proof)
    { name: "current_password" },
  ],
};

export default usersService;
