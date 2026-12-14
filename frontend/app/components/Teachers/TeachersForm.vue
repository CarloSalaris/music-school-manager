<template>
  <div v-if="form" class="flex flex-col gap-4">
    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Nome"
        input-id="teachers-nome"
        required
        :error="errors.nome?.[0]"
        :dirty="isFieldDirty('nome')"
      >
        <InputText id="teachers-nome" v-model="form.nome" />
      </FormGroup>
      <FormGroup
        label="Cognome"
        input-id="teachers-cognome"
        required
        :error="errors.cognome?.[0]"
        :dirty="isFieldDirty('cognome')"
      >
        <InputText id="teachers-cognome" v-model="form.cognome" />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Email"
        input-id="teachers-email"
        :error="errors.email?.[0]"
        :dirty="isFieldDirty('email')"
      >
        <InputText id="teachers-email" v-model="form.email" type="email" />
      </FormGroup>
      <FormGroup
        label="Telefono"
        input-id="teachers-telefono"
        :error="errors.telefono?.[0]"
        :dirty="isFieldDirty('telefono')"
      >
        <InputText id="teachers-telefono" v-model="form.telefono" />
      </FormGroup>
    </div>

    <FormGroup
      label="Strumenti insegnati"
      input-id="teachers-instrument-ids"
      :error="instrumentsError"
      :dirty="isFieldDirty('instrument_ids')"
    >
      <!-- Inactive instruments stay visible on whoever has them, but can't be picked -->
      <MultiSelect
        v-model="form.instrument_ids"
        input-id="teachers-instrument-ids"
        aria-label="Strumenti insegnati"
        :options="lookupStore.options('instruments')"
        option-label="label"
        option-value="value"
        option-disabled="disabled"
        display="chip"
        placeholder="Nessuno"
        filter
        fluid
      />
    </FormGroup>

    <FormGroup
      label="Insegnante attivo"
      input-id="teachers-attivo"
      inline
      :error="errors.attivo?.[0]"
      :dirty="isFieldDirty('attivo')"
    >
      <Checkbox v-model="form.attivo" binary input-id="teachers-attivo" />
    </FormGroup>

    <FormGroup
      label="Note"
      input-id="teachers-note"
      :error="errors.note?.[0]"
      :dirty="isFieldDirty('note')"
    >
      <Textarea id="teachers-note" v-model="form.note" rows="3" />
    </FormGroup>
  </div>
</template>

<script setup>
const modalStore = useModalStore();
const lookupStore = useLookupStore();

lookupStore.load(["instruments"]);

// The form reads from the ModalStore — it doesn't know it's inside a modal.
const form = computed(() => modalStore.form ?? {});

// Laravel validation errors from the last failed submit: { field: [messages] }
const errors = computed(() => modalStore.error?.errors ?? {});

// Errors on the list ("instrument_ids") or on one of its items ("instrument_ids.0")
const instrumentsError = computed(
  () =>
    Object.entries(errors.value).find(([field]) =>
      field.startsWith("instrument_ids"),
    )?.[1]?.[0],
);

// Highlights fields changed from the loaded record (edit only)
const isFieldDirty = (field) => modalStore.isFieldDirty(field);
</script>
