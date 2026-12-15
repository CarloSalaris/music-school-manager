<template>
  <ListIndex
    :service="enrollmentsService"
    :can-add="authStore.can('enrollments.create')"
    @add="onAdd"
    @row-click="onEdit"
    @cell-click="onCellClick"
  >
    <template #filters>
      <FiltersEnrollments />
    </template>
  </ListIndex>
</template>

<script setup>
import { markRaw } from "vue";
import enrollmentsService from "~/services/enrollmentsService";
import studentsService from "~/services/studentsService";
import EnrollmentsForm from "~/components/Enrollments/EnrollmentsForm.vue";
import StudentsForm from "~/components/Students/StudentsForm.vue";

definePageMeta({
  layout: "default",
  permission: "enrollments.view",
});

const authStore = useAuthStore();
const lookupStore = useLookupStore();
const modal = useModal();
const modalConfig = {
  title: "$$ iscrizione",
  service: enrollmentsService,
  component: markRaw(EnrollmentsForm),
  event: "Enrollments:refreshList",
  size: "lg",
};

function onAdd() {
  modal.open(modalConfig);
}

function onEdit(row) {
  modal.open({
    ...modalConfig,
    id: row.id,
    showDelete: authStore.can("enrollments.delete"),
    readonly: !authStore.can("enrollments.update"),
  });
}

// The student column is a link: their record opens over the list
function onCellClick({ field, row }) {
  if (field !== "student_id") return;
  modal.open({
    title: "$$ allievo",
    service: studentsService,
    component: markRaw(StudentsForm),
    id: row.student_id,
    readonly: !authStore.can("students.update"),
    // A renamed student shows the new name here too
    event: "Enrollments:refreshList",
    size: "lg",
    onClose: ({ action }) => {
      if (action) lookupStore.invalidate("students");
    },
  });
}
</script>
