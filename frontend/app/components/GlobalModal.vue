<template>
  <!-- Only the fields scroll, so the footer stays in view under a form taller
       than the dialog (useModal makes the dialog's content a flex column) -->
  <form ref="formEl" class="flex flex-col min-h-0" @submit.prevent="onConfirm">
    <!-- p-2: room for the focus rings, which the scrolling area would clip -->
    <div class="min-h-0 overflow-y-auto p-2">
      <!-- Inner form component, loaded dynamically. A disabled fieldset
           disables every native input inside it, for read-only modals -->
      <fieldset :disabled="modalConfig.readonly" class="min-w-0">
        <component :is="resolvedComponent" />
      </fieldset>
    </div>

    <!-- Footer with actions -->
    <div
      v-if="modalConfig.showFooter"
      class="flex items-center justify-between gap-2 pt-4 mt-2 mx-2 mb-2 border-t border-surface-200 dark:border-surface-700"
    >
      <!-- Delete button (left) -->
      <div>
        <Button
          v-if="showDelete"
          type="button"
          label="Elimina"
          icon="pi pi-trash"
          severity="danger"
          outlined
          :disabled="loading"
          @click="onDelete"
        />
      </div>

      <!-- Submit button (right) -->
      <div class="flex gap-2">
        <Button
          type="submit"
          :label="modalConfig.confirmText"
          :loading="loading"
          :disabled="!canSubmit"
        />
      </div>
    </div>
  </form>
</template>

<script setup lang="ts">
import { inject } from "vue";

type ModalForm = Record<string, unknown>;

type DialogRef = {
  value: {
    data: {
      modalConfig: {
        component: string | object;
        showFooter: boolean;
        readonly: boolean;
        confirmText: string;
        showDelete: boolean | ((form: ModalForm) => boolean);
        submitOptions?: Record<string, unknown>;
      };
      submitForm: (
        options: Record<string, unknown>,
        form: ModalForm,
      ) => Promise<ModalForm | null | undefined | false>;
      fetchDelete: (id: unknown) => Promise<unknown>;
      // A getter, not the ref: PrimeVue makes `data` reactive, which would
      // unwrap the ref into a snapshot taken when the dialog opens
      getSubmitError: () => unknown;
      // Closes after asking, if the form has unsaved changes
      requestClose: () => Promise<void>;
      // False while another modal is open over this one
      isTopmost: () => boolean;
    };
    close: (result?: { action: string }) => void;
  };
};

// Provided by PrimeVue's DynamicDialog. Without it this component can't work,
// so fail loudly instead of breaking later on an undefined config
const injectedDialogRef = inject<DialogRef>("dialogRef");
if (!injectedDialogRef) {
  throw new Error("GlobalModal must be opened through useModal()");
}
const dialogRef: DialogRef = injectedDialogRef;
const modalStore = useModalStore();

// Set once by useModal when the dialog opens, never replaced afterwards
const {
  modalConfig,
  submitForm,
  fetchDelete,
  getSubmitError,
  requestClose,
  isTopmost,
} = dialogRef.value.data;

const formEl = ref<HTMLFormElement>();

const loading = computed(() => modalStore.loading);
const form = computed(() => modalStore.form ?? {});

// Resolve the inner component by name (e.g. "StudentsForm")
const resolvedComponent = computed(() => {
  const c = modalConfig.component;
  return typeof c === "string" ? resolveComponent(c) : c;
});

// showDelete can be a boolean or a function of the form
const showDelete = computed(() => {
  const sd = modalConfig.showDelete;
  if (typeof sd === "function") return sd(form.value);
  return sd;
});

// Editing with nothing changed: saving would only bump updated_at
const canSubmit = computed(() => !form.value.id || modalStore.isDirty());

// Editing a field after a failed submit drops its validation message
watch(
  () => ({ ...form.value }),
  (now, before) => {
    const error = modalStore.error as {
      errors?: Record<string, unknown>;
    } | null;
    if (!error?.errors) return;
    error.errors = Object.fromEntries(
      Object.entries(error.errors).filter(
        ([field]) => now[field] === before[field],
      ),
    );
  },
);

// Escape closes like the header's X (the dialog's own handler is off). Heard
// before the inner widgets (capture): Select and DataTable cancel the key even
// with nothing to close. It's theirs only while their panel is open: the
// focused input says so (aria-expanded), or the focus is in the panel itself,
// which sits outside the dialog.
useEventListener(
  document,
  "keydown",
  (event: KeyboardEvent) => {
    if (event.key !== "Escape" || event.isComposing || !isTopmost()) return;
    const target = event.target as HTMLElement;
    const dialogEl = formEl.value?.closest("[role=dialog]");
    if (target !== document.body && !dialogEl?.contains(target)) return;
    if (target.getAttribute("aria-expanded") === "true") return;
    requestClose();
  },
  { capture: true },
);

// Listen for programmatic close; stop with the same handler so other
// listeners of the event are left alone
const onCloseRequest = () => {
  if (isTopmost()) dialogRef.value.close();
};

onMounted(() => {
  useListen("GlobalModal:close", onCloseRequest);
  // PrimeVue's Dialog focuses the [autofocus] element once its open
  // transition ends: mark the form's first field (none to edit when read-only)
  if (modalConfig.readonly) return;
  formEl.value
    ?.querySelector(
      "input:not([type=hidden]):not(:disabled), textarea, select, [role=combobox]",
    )
    ?.setAttribute("autofocus", "");
});

onBeforeUnmount(() => {
  useStopListen("GlobalModal:close", onCloseRequest);
});

async function onConfirm() {
  modalStore.error = null;
  const submitOptions = {
    filterFields: true,
    notifyError: false,
    ...modalConfig.submitOptions,
  };

  const result = await submitForm(submitOptions, form.value);
  if (result) {
    // Replace, not $patch: $patch would deep-merge into the old form
    modalStore.form = toRaw(result);
    dialogRef.value.close({ action: "submit" });
    return;
  }

  // No error means the submit was skipped (one already in flight).
  // Validation errors (422) go to the inner form, shown under each field;
  // anything else would be invisible there, so it gets a toast.
  const error = getSubmitError() as {
    errors?: unknown;
    error?: string;
  } | null;
  if (!error) return;
  modalStore.error = error;
  if (!error.errors) toastError(error.error ?? "Errore nel salvataggio");
}

async function onDelete() {
  const result = await fetchDelete(form.value.id);
  if (result) {
    dialogRef.value.close({ action: "delete" });
  }
}
</script>
