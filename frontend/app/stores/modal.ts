import { defineStore } from "pinia";
import { inject } from "vue";

/**
 * The store of the modal open at that level (0: over the page, 1: over another
 * modal, …), so a record opened from a form leaves that form as it was.
 */
export const modalStoreAt = (level: number) =>
  defineStore(`ModalStore${level}`, {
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
  })();

/** The store of the modal this component is in; only inside a modal */
export const useModalStore = () => {
  // Provided by PrimeVue's Dialog; `level` is set by useModal
  const dialogRef = inject<{ value: { data: { level: number } } }>("dialogRef");
  if (!dialogRef) throw new Error("useModalStore() works only inside a modal");
  return modalStoreAt(dialogRef.value.data.level);
};
