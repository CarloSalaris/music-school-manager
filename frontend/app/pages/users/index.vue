<template>
  <ListIndex :service="usersService" @add="onAdd" @row-click="onEdit">
    <template #filters>
      <FiltersUsers />
    </template>
  </ListIndex>
</template>

<script setup>
import { markRaw } from "vue";
import usersService from "~/services/usersService";
import UsersForm from "~/components/Users/UsersForm.vue";

definePageMeta({
  layout: "default",
  permission: "users.view",
});

const authStore = useAuthStore();
const modal = useModal();
const modalConfig = {
  title: "$$ utente",
  service: usersService,
  component: markRaw(UsersForm),
  event: "Users:refreshList",
  size: "md",
};

function onAdd() {
  modal.open(modalConfig);
}

function onEdit(row) {
  modal.open({
    ...modalConfig,
    id: row.id,
    // Nobody deletes their own account (the API refuses it too)
    showDelete: (form) =>
      authStore.can("users.delete") && form.id !== authStore.user?.id,
  });
}
</script>
