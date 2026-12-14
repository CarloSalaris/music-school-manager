<template>
  <ListIndex
    :service="studentsService"
    :can-add="authStore.can('students.create')"
    @add="onAdd"
    @row-click="onEdit"
  >
    <template #filters>
      <FiltersStudents />
    </template>
  </ListIndex>
</template>

<script setup>
import { markRaw } from "vue";
import studentsService from "~/services/studentsService";
import StudentsForm from "~/components/Students/StudentsForm.vue";

definePageMeta({
  layout: "default",
  permission: "students.view",
});

const authStore = useAuthStore();
const lookupStore = useLookupStore();
const modal = useModal();
const modalConfig = {
  title: "$$ allievo",
  service: studentsService,
  component: markRaw(StudentsForm),
  event: "Students:refreshList",
  size: "lg",
  // Saved or deleted: the selects that list students load them again
  onClose: ({ action }) => {
    if (action) lookupStore.invalidate("students");
  },
};

function onAdd() {
  modal.open(modalConfig);
}

function onEdit(row) {
  modal.open({
    ...modalConfig,
    id: row.id,
    showDelete: authStore.can("students.delete"),
    readonly: !authStore.can("students.update"),
  });
}
</script>
