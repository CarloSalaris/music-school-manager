<template>
  <ListIndex :service="teachersService" @add="onAdd" @row-click="onEdit">
    <template #filters>
      <FiltersTeachers />
    </template>
  </ListIndex>
</template>

<script setup>
import { markRaw } from "vue";
import teachersService from "~/services/teachersService";
import TeachersForm from "~/components/Teachers/TeachersForm.vue";

definePageMeta({
  layout: "default",
  permission: "teachers.view",
});

const authStore = useAuthStore();
const lookupStore = useLookupStore();
const modal = useModal();
const modalConfig = {
  title: "$$ insegnante",
  service: teachersService,
  component: markRaw(TeachersForm),
  event: "Teachers:refreshList",
  size: "lg",
  // Saved or deleted: the selects that list teachers (and their instruments) load them again
  onClose: ({ action }) => {
    if (action) lookupStore.invalidate("teachers");
  },
};

function onAdd() {
  modal.open(modalConfig);
}

function onEdit(row) {
  modal.open({
    ...modalConfig,
    id: row.id,
    showDelete: authStore.can("teachers.delete"),
  });
}
</script>
