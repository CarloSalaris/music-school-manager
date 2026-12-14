/**
 * LookupStore — the choices of the selects that list records (instruments,
 * roles, …), loaded from `GET /lookups` and kept for the session.
 *
 * A form or filter asks for what it needs with `load(names)` (one request for
 * every name not loaded yet) and reads `options(name)`. After a lookup's
 * records change, `invalidate(name)` makes the next `load` fetch it again.
 */
import { defineStore } from "pinia";
import type { LookupOption } from "~/types/serviceInterface";

// Requests in flight, by lookup name: a form and a filter asking at once share one
const pending = new Map<string, Promise<void>>();

export const useLookupStore = defineStore("LookupStore", {
  state: () => ({
    lookups: {} as Record<string, LookupOption[]>,
  }),

  getters: {
    options:
      (state) =>
      (name: string): LookupOption[] =>
        state.lookups[name] ?? [],
  },

  actions: {
    async load(names: string[]) {
      const missing = names.filter(
        (name) => !(name in this.lookups) && !pending.has(name),
      );

      if (missing.length) {
        const request = useNuxtApp()
          .$fetchApi.get<{ data: Record<string, LookupOption[]> }>("/lookups", {
            params: { names: missing },
          })
          .then((response) => {
            Object.assign(this.lookups, response.data);
          })
          .catch((err: unknown) => {
            toastError(
              (err as { error?: string })?.error ??
                "Errore nel caricamento delle opzioni",
            );
          })
          .finally(() => missing.forEach((name) => pending.delete(name)));
        missing.forEach((name) => pending.set(name, request));
      }

      await Promise.all(names.map((name) => pending.get(name)));
    },

    invalidate(name: string) {
      const { [name]: _dropped, ...rest } = this.lookups;
      this.lookups = rest;
    },

    // On sign-out: the next user may not be allowed the same lookups
    clear() {
      this.lookups = {};
    },
  },
});
