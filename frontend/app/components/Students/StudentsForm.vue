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
      <!-- Whoever only reads students doesn't get it, or the address, from
           the API (Student::PRIVATE_FIELDS) -->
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

    <!-- Not for whoever only reads students: not sent to them either -->
    <fieldset v-if="!modalStore.readonly" class="min-w-0">
      <legend class="mb-4" :class="SECTION_TITLE_CLASS">Indirizzo</legend>
      <div class="grid gap-4 md:grid-cols-10">
        <FormGroup
          class="md:col-span-5"
          label="Via e numero civico"
          input-id="students-indirizzo"
          :error="errors.indirizzo?.[0]"
          :dirty="isFieldDirty('indirizzo')"
        >
          <InputText id="students-indirizzo" v-model="form.indirizzo" />
        </FormGroup>
        <FormGroup
          class="md:col-span-3"
          label="Città"
          input-id="students-citta"
          :error="errors.citta?.[0]"
          :dirty="isFieldDirty('citta')"
        >
          <InputText id="students-citta" v-model="form.citta" />
        </FormGroup>
        <FormGroup
          class="md:col-span-2"
          label="CAP"
          input-id="students-cap"
          :error="errors.cap?.[0]"
          :dirty="isFieldDirty('cap')"
        >
          <InputText id="students-cap" v-model="form.cap" />
        </FormGroup>
      </div>
    </fieldset>

    <!-- Who to contact on the student's behalf: a parent, a guardian, a
         support administrator. The title names the section for screen
         readers, whose "Nome" would otherwise read like the student's.
         <details>, not a toggle button: a read-only modal disables buttons -->
    <details
      class="group"
      aria-labelledby="students-referente-title"
      :open="referenteOpen"
      @toggle="referenteOpen = $event.target.open"
    >
      <summary
        id="students-referente-title"
        class="flex items-center gap-2 w-fit cursor-pointer"
        :class="SECTION_TITLE_CLASS"
      >
        Referente
        <i
          class="pi pi-chevron-down text-xs transition-transform group-open:rotate-180"
          aria-hidden="true"
        />
      </summary>
      <div class="flex flex-col gap-4 mt-4">
        <div class="grid grid-cols-2 gap-4">
          <FormGroup
            label="Nome"
            input-id="students-referente-nome"
            :error="errors.referente_nome?.[0]"
            :dirty="isFieldDirty('referente_nome')"
          >
            <InputText
              id="students-referente-nome"
              v-model="form.referente_nome"
            />
          </FormGroup>
          <FormGroup
            label="Cognome"
            input-id="students-referente-cognome"
            :error="errors.referente_cognome?.[0]"
            :dirty="isFieldDirty('referente_cognome')"
          >
            <InputText
              id="students-referente-cognome"
              v-model="form.referente_cognome"
            />
          </FormGroup>
          <FormGroup
            label="Relazione"
            input-id="students-referente-relazione"
            :error="errors.referente_relazione?.[0]"
            :dirty="isFieldDirty('referente_relazione')"
          >
            <InputText
              id="students-referente-relazione"
              v-model="form.referente_relazione"
              :placeholder="modalStore.readonly ? '' : 'es. madre, tutore'"
            />
          </FormGroup>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <FormGroup
            label="Email"
            input-id="students-referente-email"
            :error="errors.referente_email?.[0]"
            :dirty="isFieldDirty('referente_email')"
          >
            <InputText
              id="students-referente-email"
              v-model="form.referente_email"
            />
          </FormGroup>
          <FormGroup
            label="Telefono"
            input-id="students-referente-telefono"
            :error="errors.referente_telefono?.[0]"
            :dirty="isFieldDirty('referente_telefono')"
          >
            <InputText
              id="students-referente-telefono"
              v-model="form.referente_telefono"
            />
          </FormGroup>
        </div>

        <!-- The list shows these contacts in place of the student's -->
        <FormGroup
          label="Contattare il referente al posto dell'allievo"
          input-id="students-contatto-referente"
          inline
          :error="errors.contatto_referente?.[0]"
          :dirty="isFieldDirty('contatto_referente')"
        >
          <Checkbox
            v-model="form.contatto_referente"
            binary
            input-id="students-contatto-referente"
          />
        </FormGroup>
      </div>
    </details>

    <!-- Stato attivo: spaced like a section, so it doesn't read as the
         referente's last field -->
    <FormGroup
      class="mt-2"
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
const SECTION_TITLE_CLASS = "text-sm font-semibold text-muted-color";

const modalStore = useModalStore();

// The form reads from the ModalStore — it doesn't know it's inside a modal.
// useModal() has already loaded the data here before opening GlobalModal.
const form = computed(() => modalStore.form ?? {});

// Laravel validation errors from the last failed submit: { field: [messages] }
const errors = computed(() => modalStore.error?.errors ?? {});

// Highlights fields changed from the loaded record (edit only)
const isFieldDirty = (field) => modalStore.isFieldDirty(field);

// The section starts open when it has something to show, and opens on a
// validation error, which would stay hidden inside it
const hasReferente = (values) =>
  Object.keys(values).some(
    (field) => field.includes("referente") && values[field],
  );
const referenteOpen = ref(hasReferente(form.value));
watch(errors, (now) => {
  if (hasReferente(now)) referenteOpen.value = true;
});

// The form keeps the API's "YYYY-MM-DD" string; DatePicker works with Date
const dataNascita = computed({
  get: () => parseIsoDate(form.value.data_nascita),
  set: (date) => {
    form.value.data_nascita = toIsoDate(date);
  },
});
</script>
