<template>
  <ListIndex :service="instrumentsService" @add="onAdd" @row-click="onEdit">
    <template #filters>
      <FiltersInstruments />
    </template>
  </ListIndex>
</template>

<script setup>
import { markRaw } from "vue";
import instrumentsService from "~/services/instrumentsService";
import InstrumentsForm from "~/components/Instruments/InstrumentsForm.vue";

definePageMeta({
  layout: "default",
  permission: "instruments.view",
});

const authStore = useAuthStore();
const modal = useModal();
const modalConfig = {
  title: "$$ strumento",
  service: instrumentsService,
  component: markRaw(InstrumentsForm),
  event: "Instruments:refreshList",
  size: "sm",
};

function onAdd() {
  modal.open(modalConfig);
}

function onEdit(row) {
  modal.open({
    ...modalConfig,
    id: row.id,
    showDelete: authStore.can("instruments.delete"),
  });
}
</script>
