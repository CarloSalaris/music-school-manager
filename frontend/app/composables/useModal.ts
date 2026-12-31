import { h, markRaw } from "vue";
import type { Component } from "vue";
import type { DialogProps } from "primevue/dialog";
import GlobalModal from "~/components/GlobalModal.vue";
import GlobalModalHeader from "~/components/GlobalModalHeader.vue";
import type { ServiceInterface } from "~/types/serviceInterface";

interface ModalConfig {
  id?: number;
  title: string;
  service: ServiceInterface;
  event: string;
  component: string | Component;
  fields?: Record<string, unknown>;
  prefill?: Record<string, unknown>;
  submitOptions?: Record<string, unknown>;
  confirmText?: string;
  showDelete?: boolean | ((form: Record<string, unknown>) => boolean);
  showFooter?: boolean;
  /** Shows the record without letting it change: no footer, inputs disabled */
  readonly?: boolean;
  size?: "sm" | "md" | "lg" | "xl";
  onClose?: (data: ModalCloseData) => void;
}

interface ModalCloseData {
  /** "" when the modal is dismissed without saving or deleting */
  action: "submit" | "delete" | "";
  form: Record<string, unknown>;
}

// Unique per opened modal: the dialog's id, used for its aria-labelledby
let modalSeq = 0;

// Levels of the open modals, the topmost last
const openLevels: number[] = [];

export const useModal = () => {
  const dialog = useDialog();

  async function open(config: ModalConfig) {
    const modalConfig = {
      component: config.component,
      id: config.id ?? null,
      title: config.title.replace(
        "$$",
        config.readonly ? "Dettagli" : config.id ? "Modifica" : "Aggiungi",
      ),
      event: config.event,
      fields: config.fields ?? {},
      prefill: config.prefill ?? {},
      submitOptions: config.submitOptions ?? {},
      confirmText: config.confirmText ?? "Conferma",
      showDelete: config.showDelete ?? false,
      showFooter: !config.readonly && (config.showFooter ?? true),
      readonly: config.readonly ?? false,
      size: config.size ?? "md",
      onClose: config.onClose,
    };

    // Create a useForm instance and load the record
    const formInstance = useForm(config.service);
    await formInstance.fetchForm(modalConfig.id ?? undefined);

    // For new records, apply prefill/fields defaults
    if (!formInstance.form.value.id) {
      formInstance.form.value = formInstance.getInitForm({
        ...modalConfig.fields,
        ...modalConfig.prefill,
      });
      // Prefilled values are the starting point, not unsaved changes
      formInstance.resetDirty();
    }

    const level = (openLevels.at(-1) ?? -1) + 1;
    openLevels.push(level);
    const modalStore = modalStoreAt(level);

    // Push data into the store for GlobalModal and the inner form to read
    // Assigning directly (no $patch) to avoid signaled error on form
    modalStore.form = toRaw(formInstance.form.value); // toRaw to avoid Vue reactivity
    modalStore.loading = formInstance.loading.value;
    modalStore.error = formInstance.error.value;
    modalStore.isDirty = formInstance.isDirty;
    modalStore.readonly = modalConfig.readonly;

    // Every close started by the user (header X, Escape) goes through here,
    // so unsaved changes are never dropped without asking
    let confirming = false;
    async function requestClose() {
      if (confirming) return; // e.g. Escape pressed again on the confirm dialog
      if (formInstance.isDirty()) {
        confirming = true;
        const discard = await useConfirm(
          "Le modifiche non salvate andranno perse.",
          {
            title: "Chiudere senza salvare?",
            confirmButtonText: "Chiudi senza salvare",
            cancelButtonText: "Continua a modificare",
          },
        );
        confirming = false;
        if (!discard) return;
      }
      instance.close();
    }

    const dialogId = `global-modal-${++modalSeq}`;
    // `id` isn't in DialogProps, but PrimeVue takes it from the attributes as
    // the dialog's id, so aria-labelledby becomes `${id}_header`
    const dialogProps: DialogProps & { id: string } = {
      id: dialogId,
      header: modalConfig.title,
      modal: true,
      // Replaced by GlobalModalHeader's X and GlobalModal's Escape handler,
      // which both call requestClose
      closable: false,
      closeOnEscape: false,
      style: {
        width: sizeToWidth(modalConfig.size),
        maxWidth: "100%", // a wide table scrolls inside it on a phone
      },
      // A flex column, so GlobalModal scrolls the fields and keeps its footer
      // in view; the content alone would scroll the footer away with them
      pt: { content: { class: "flex flex-col" } },
    };

    // Open the dialog
    const instance = dialog.open(GlobalModal, {
      props: dialogProps,
      templates: {
        header: markRaw(() =>
          h(GlobalModalHeader, {
            title: modalConfig.title,
            titleId: `${dialogId}_header`,
            onClose: requestClose,
          }),
        ),
      },
      data: {
        modalConfig,
        level,
        isTopmost: () => openLevels.at(-1) === level,
        submitForm: formInstance.submitForm,
        fetchDelete: formInstance.fetchDelete,
        getSubmitError: () => formInstance.error.value,
        requestClose,
      },
      onClose: (options) => {
        openLevels.splice(openLevels.indexOf(level), 1);
        const closeData: ModalCloseData = {
          action: options?.data?.action ?? "",
          form: modalStore.form ?? {},
        };
        modalConfig.onClose?.(closeData);
        // Only a submit or a delete changes data: a dismissed modal has
        // nothing for listeners (e.g. the list) to refresh
        if (modalConfig.event && closeData.action) {
          sendEvent(modalConfig.event, closeData.form);
        }
        modalStore.$reset();
      },
    });
  }

  function close() {
    sendEvent("GlobalModal:close");
  }

  return { open, close };
};

function sizeToWidth(size: string): string {
  const map: Record<string, string> = {
    sm: "25rem",
    md: "40rem",
    lg: "55rem",
    xl: "70rem",
  };
  return map[size] ?? "40rem"; //Default to md
}
