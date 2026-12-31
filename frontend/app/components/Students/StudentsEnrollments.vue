<template>
  <FormSection title="Iscrizioni">
    <Message v-if="error" severity="error">{{ error }}</Message>
    <DataTable
      v-else
      :value="enrollments"
      :loading="loading"
      size="small"
      row-hover
      selection-mode="single"
      @row-select="onOpen($event.data)"
    >
      <template #empty>
        <p v-if="!loading" class="text-muted-color">Nessuna iscrizione</p>
      </template>
      <Column
        v-for="column in COLUMNS"
        :key="column.field"
        :header="column.label"
      >
        <template #body="{ data }">{{ column.format(data) }}</template>
      </Column>
    </DataTable>
  </FormSection>
</template>

<script setup>
import { markRaw } from "vue";
import enrollmentsService from "~/services/enrollmentsService";
import EnrollmentsForm from "~/components/Enrollments/EnrollmentsForm.vue";

// The student's enrollments inside their form: a row opens the enrollment in
// a modal over this one
const props = defineProps({
  studentId: {
    type: Number,
    required: true,
  },
});

// As in the enrollments list, without the student
const COLUMNS = [
  ...enrollmentsService.listConfig.columns.filter(({ field }) =>
    ["instrument", "teacher", "data_inizio"].includes(field),
  ),
  {
    label: "Stato",
    field: "attivo",
    format: (row) => (row.attivo ? "Attiva" : "Conclusa"),
  },
];

const authStore = useAuthStore();
const modal = useModal();
const { enrollments, loading, error, fetchEnrollments } = useStudentEnrollments(
  props.studentId,
);
fetchEnrollments();

function onOpen(row) {
  modal.open({
    title: "$$ iscrizione",
    service: enrollmentsService,
    component: markRaw(EnrollmentsForm),
    event: "Enrollments:refreshList",
    size: "lg",
    id: row.id,
    showDelete: authStore.can("enrollments.delete"),
    readonly: !authStore.can("enrollments.update"),
  });
}

// Sent when that modal saves or deletes
onMounted(() => useListen("Enrollments:refreshList", fetchEnrollments));
onBeforeUnmount(() =>
  useStopListen("Enrollments:refreshList", fetchEnrollments),
);
</script>
