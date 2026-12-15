<template>
  <div v-if="form" class="flex flex-col gap-4">
    <!-- Dati anagrafici -->
    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Nome"
        input-id="students-nome"
        required
        :error="errors.nome?.[0]"
        :dirty="isFieldDirty('nome')"
      >
        <InputText id="students-nome" v-model="form.nome" />
      </FormGroup>
      <FormGroup
        label="Cognome"
        input-id="students-cognome"
        required
        :error="errors.cognome?.[0]"
        :dirty="isFieldDirty('cognome')"
      >
        <InputText id="students-cognome" v-model="form.cognome" />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Email"
        input-id="students-email"
        :error="errors.email?.[0]"
        :dirty="isFieldDirty('email')"
      >
        <InputText id="students-email" v-model="form.email" />
      </FormGroup>
      <FormGroup
        label="Telefono"
        input-id="students-telefono"
        :error="errors.telefono?.[0]"
        :dirty="isFieldDirty('telefono')"
      >
        <InputText id="students-telefono" v-model="form.telefono" />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Data di nascita"
        input-id="students-data-nascita"
        :error="errors.data_nascita?.[0]"
        :dirty="isFieldDirty('data_nascita')"
      >
        <DatePicker
          v-model="dataNascita"
          input-id="students-data-nascita"
          date-format="dd/mm/yy"
          show-icon
        />
      </FormGroup>
      <!-- Whoever only reads students doesn't get it from the API (Student::PRIVATE_FIELDS) -->
      <FormGroup
        v-if="!modalStore.readonly"
        label="Codice fiscale"
        input-id="students-codice-fiscale"
        :error="errors.codice_fiscale?.[0]"
        :dirty="isFieldDirty('codice_fiscale')"
      >
        <InputText id="students-codice-fiscale" v-model="form.codice_fiscale" />
      </FormGroup>
    </div>

    <!-- Genitore: the contact a teacher needs for a minor -->
    <h3 class="text-sm font-semibold text-muted-color mt-2">
      Genitore o tutore
    </h3>
    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Nome"
        input-id="students-genitore-nome"
        :error="errors.genitore_nome?.[0]"
        :dirty="isFieldDirty('genitore_nome')"
      >
        <InputText id="students-genitore-nome" v-model="form.genitore_nome" />
      </FormGroup>
      <FormGroup
        label="Cognome"
        input-id="students-genitore-cognome"
        :error="errors.genitore_cognome?.[0]"
        :dirty="isFieldDirty('genitore_cognome')"
      >
        <InputText
          id="students-genitore-cognome"
          v-model="form.genitore_cognome"
        />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Email"
        input-id="students-genitore-email"
        :error="errors.genitore_email?.[0]"
        :dirty="isFieldDirty('genitore_email')"
      >
        <InputText id="students-genitore-email" v-model="form.genitore_email" />
      </FormGroup>
      <FormGroup
        label="Telefono"
        input-id="students-genitore-telefono"
        :error="errors.genitore_telefono?.[0]"
        :dirty="isFieldDirty('genitore_telefono')"
      >
        <InputText
          id="students-genitore-telefono"
          v-model="form.genitore_telefono"
        />
      </FormGroup>
    </div>

    <!-- Stato attivo -->
    <FormGroup
      label="Allievo attivo"
      input-id="students-attivo"
      inline
      :error="errors.attivo?.[0]"
      :dirty="isFieldDirty('attivo')"
    >
      <Checkbox v-model="form.attivo" binary input-id="students-attivo" />
    </FormGroup>

    <!-- Note -->
    <FormGroup
      label="Note"
      input-id="students-note"
      :error="errors.note?.[0]"
      :dirty="isFieldDirty('note')"
    >
      <Textarea id="students-note" v-model="form.note" rows="3" />
    </FormGroup>
  </div>
</template>

<script setup>
const modalStore = useModalStore();

// The form reads from the ModalStore — it doesn't know it's inside a modal.
// useModal() has already loaded the data here before opening GlobalModal.
const form = computed(() => modalStore.form ?? {});

// Laravel validation errors from the last failed submit: { field: [messages] }
const errors = computed(() => modalStore.error?.errors ?? {});

// Highlights fields changed from the loaded record (edit only)
const isFieldDirty = (field) => modalStore.isFieldDirty(field);

// The form keeps the API's "YYYY-MM-DD" string; DatePicker works with Date
const dataNascita = computed({
  get: () => parseIsoDate(form.value.data_nascita),
  set: (date) => {
    form.value.data_nascita = toIsoDate(date);
  },
});
</script>
