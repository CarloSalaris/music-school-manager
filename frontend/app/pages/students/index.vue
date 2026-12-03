<template>
  <ListIndex :service="studentsService" @add="onAdd" @row-click="onEdit">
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
});

const modal = useModal();
const modalConfig = {
  title: "$$ allievo",
  service: studentsService,
  component: markRaw(StudentsForm),
  event: "Students:refreshList",
  size: "lg",
};

function onAdd() {
  modal.open(modalConfig);
}

function onEdit(row) {
  modal.open({ ...modalConfig, id: row.id, showDelete: true });
}
</script>
