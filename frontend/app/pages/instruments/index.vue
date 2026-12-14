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
const lookupStore = useLookupStore();
const modal = useModal();
const modalConfig = {
  title: "$$ strumento",
  service: instrumentsService,
  component: markRaw(InstrumentsForm),
  event: "Instruments:refreshList",
  size: "sm",
  // Saved or deleted: the selects that list instruments load them again
  onClose: ({ action }) => {
    if (action) lookupStore.invalidate("instruments");
  },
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
