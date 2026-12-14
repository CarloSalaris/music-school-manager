<template>
  <ListIndex :service="enrollmentsService" @add="onAdd" @row-click="onEdit">
    <template #filters>
      <FiltersEnrollments />
    </template>
  </ListIndex>
</template>

<script setup>
import { markRaw } from "vue";
import enrollmentsService from "~/services/enrollmentsService";
import EnrollmentsForm from "~/components/Enrollments/EnrollmentsForm.vue";

definePageMeta({
  layout: "default",
  permission: "enrollments.view",
});

const authStore = useAuthStore();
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
  });
}
</script>
