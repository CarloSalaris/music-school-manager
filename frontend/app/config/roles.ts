// The roles a user can have, for the role select and filter. Names and labels
// only: what each role may do comes from the API (`can()` in the auth store).
// Static until the LookupStore exists; keep in step with the backend's
// App\Enums\Role.
import type { FilterOption } from "~/types/serviceInterface";

export const roleOptions: FilterOption[] = [
  {
    label: "Admin",
    value: "admin",
  },
  {
    label: "Segreteria",
    value: "segreteria",
  },
  {
    label: "Insegnante",
    value: "insegnante",
  },
];
