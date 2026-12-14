<template>
  <div v-if="form" class="flex flex-col gap-4">
    <FormGroup
      label="Allievo"
      input-id="enrollments-student"
      required
      :error="errors.student_id?.[0]"
      :dirty="isFieldDirty('student_id')"
    >
      <!-- The label's `for` can't name Select's combobox (a span): name it here -->
      <Select
        v-model="form.student_id"
        input-id="enrollments-student"
        aria-label="Allievo"
        :options="lookupStore.options('students')"
        option-label="label"
        option-value="value"
        option-disabled="disabled"
        placeholder="Scegli l'allievo"
        :disabled="modalStore.readonly"
        filter
        fluid
      />
    </FormGroup>

    <div class="grid grid-cols-2 gap-4">
      <FormGroup
        label="Strumento"
        input-id="enrollments-instrument"
        required
        :error="errors.instrument_id?.[0]"
        :dirty="isFieldDirty('instrument_id')"
      >
        <Select
          v-model="form.instrument_id"
          input-id="enrollments-instrument"
          aria-label="Strumento"
          :options="lookupStore.options('instruments')"
          option-label="label"
          option-value="value"
          option-disabled="disabled"
          placeholder="Scegli lo strumento"
          :disabled="modalStore.readonly"
          fluid
        />
      </FormGroup>
      <FormGroup
        label="Insegnante"
        input-id="enrollments-teacher"
        required
        :error="errors.teacher_id?.[0]"
        :dirty="isFieldDirty('teacher_id')"
      >
        <Select
          v-model="form.teacher_id"
          input-id="enrollments-teacher"
          aria-label="Insegnante"
          :options="teacherOptions"
          option-label="label"
          option-value="value"
          option-disabled="disabled"
          :placeholder="
            form.instrument_id ? 'Scegli l\'insegnante' : 'Prima lo strumento'
          "
          :disabled="modalStore.readonly || !form.instrument_id"
          empty-message="Nessun insegnante per questo strumento"
          fluid
        />
      </FormGroup>
    </div>

    <div class="grid grid-cols-2 items-end gap-4">
      <FormGroup
        label="Data di inizio"
        input-id="enrollments-data-inizio"
        required
        :error="errors.data_inizio?.[0]"
        :dirty="isFieldDirty('data_inizio')"
      >
        <DatePicker
          v-model="dataInizio"
          input-id="enrollments-data-inizio"
          date-format="dd/mm/yy"
          show-icon
        />
      </FormGroup>
      <FormGroup
        label="Iscrizione attiva"
        input-id="enrollments-attivo"
        inline
        class="mb-2.5 ml-0.5"
        :error="errors.attivo?.[0]"
        :dirty="isFieldDirty('attivo')"
      >
        <!-- TODO: make this specific fix (margins) a general rule to align the checkboxes with the center of the input cells in the form, to avoid having to adjust it by hand every time -->
        <Checkbox v-model="form.attivo" binary input-id="enrollments-attivo" />
      </FormGroup>
    </div>

    <FormGroup
      label="Note"
      input-id="enrollments-note"
      :error="errors.note?.[0]"
      :dirty="isFieldDirty('note')"
    >
      <Textarea id="enrollments-note" v-model="form.note" rows="3" />
    </FormGroup>
  </div>
</template>

<script setup>
const modalStore = useModalStore();
const lookupStore = useLookupStore();

lookupStore.load(["students", "instruments", "teachers"]);

// The form reads from the ModalStore — it doesn't know it's inside a modal.
const form = computed(() => modalStore.form ?? {});

// Laravel validation errors from the last failed submit: { field: [messages] }
const errors = computed(() => modalStore.error?.errors ?? {});

// Highlights fields changed from the loaded record (edit only)
const isFieldDirty = (field) => modalStore.isFieldDirty(field);

// Only who teaches the chosen instrument (the API refuses anyone else); the
// current teacher stays listed so an older enrollment still shows its own
const teacherOptions = computed(() =>
  lookupStore
    .options("teachers")
    .filter(
      (teacher) =>
        teacher.instrument_ids.includes(form.value.instrument_id) ||
        teacher.value === form.value.teacher_id,
    ),
);

// A new instrument drops a teacher who doesn't teach it
watch(
  () => form.value.instrument_id,
  (instrumentId) => {
    const teacher = lookupStore
      .options("teachers")
      .find((option) => option.value === form.value.teacher_id);
    if (teacher && !teacher.instrument_ids.includes(instrumentId)) {
      form.value.teacher_id = null;
    }
  },
);

// The form keeps the API's "YYYY-MM-DD" string; DatePicker works with Date
const dataInizio = computed({
  get: () => parseIsoDate(form.value.data_inizio),
  set: (date) => {
    form.value.data_inizio = toIsoDate(date);
  },
});
</script>
