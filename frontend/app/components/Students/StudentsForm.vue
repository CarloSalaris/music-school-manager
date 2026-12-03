<template>
  <div v-if="form" class="flex flex-col gap-4">
    <!-- Dati anagrafici -->
    <div class="grid grid-cols-2 gap-4">
      <FormGroup label="Nome" input-id="students-nome" required>
        <InputText id="students-nome" v-model="form.nome" />
      </FormGroup>
      <FormGroup label="Cognome" input-id="students-cognome" required>
        <InputText id="students-cognome" v-model="form.cognome" />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup label="Email" input-id="students-email">
        <InputText id="students-email" v-model="form.email" />
      </FormGroup>
      <FormGroup label="Telefono" input-id="students-telefono">
        <InputText id="students-telefono" v-model="form.telefono" />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup label="Data di nascita" input-id="students-data-nascita">
        <DatePicker
          v-model="dataNascita"
          input-id="students-data-nascita"
          date-format="dd/mm/yy"
          show-icon
        />
      </FormGroup>
      <FormGroup label="Codice fiscale" input-id="students-codice-fiscale">
        <InputText id="students-codice-fiscale" v-model="form.codice_fiscale" />
      </FormGroup>
    </div>

    <!-- Stato attivo -->
    <div class="flex items-center gap-2">
      <Checkbox v-model="form.attivo" :binary="true" input-id="attivo" />
      <label for="attivo" class="text-sm text-surface-700 dark:text-surface-200"
        >Allievo attivo</label
      >
    </div>

    <!-- Note -->
    <FormGroup label="Note" input-id="students-note">
      <Textarea id="students-note" v-model="form.note" rows="3" />
    </FormGroup>
  </div>
</template>

<script setup>
const modalStore = useModalStore();

// The form reads from the ModalStore — it doesn't know it's inside a modal.
// useModal() has already loaded the data here before opening GlobalModal.
const form = computed(() => modalStore.form ?? {});

// The form keeps the API's "YYYY-MM-DD" string; DatePicker works with Date
const dataNascita = computed({
  get: () => parseIsoDate(form.value.data_nascita),
  set: (date) => {
    form.value.data_nascita = toIsoDate(date);
  },
});
</script>
