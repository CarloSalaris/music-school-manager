import { defineStore } from "pinia";

export const useModalStore = defineStore("ModalStore", {
  state: () => ({
    loading: false,
    error: null as unknown,
    form: null as Record<string, unknown> | null,
    formOptions: null as Record<string, unknown> | null,
    extra: null as unknown,
    // The open form's useForm().isDirty, set by useModal
    isDirty: (() => false) as (field?: string) => boolean,
    // Set by useModal: a form with Selects disables them (the fieldset covers the rest)
    readonly: false,
  }),
  getters: {
    /** A field changed from its loaded value: only for an existing record, not a new one */
    isFieldDirty:
      (state) =>
      (field: string): boolean =>
        Boolean(state.form?.id) && state.isDirty(field),
    /** At least one field changed: same rule as isFieldDirty */
    hasDirtyFields: (state): boolean =>
      Boolean(state.form?.id) && state.isDirty(),
  },
  actions: {
    $reset() {
      this.loading = false;
      this.error = null;
      this.form = null;
      this.formOptions = null;
      this.extra = null;
      this.isDirty = () => false;
      this.readonly = false;
    },
  },
});
