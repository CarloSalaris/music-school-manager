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

    <!-- A minor's age is circled: a shape, not only a color, with the word
         on hover and for screen readers. Every age gets the same box, so
         the numbers stay aligned -->
    <template #cell-eta="{ row }">
      <span
        v-tooltip.top="row.is_minorenne ? 'Minorenne' : null"
        class="inline-flex size-7 items-center justify-center rounded-full tabular-nums"
        :class="
          row.is_minorenne &&
          'bg-(--p-tag-info-background) text-(--p-tag-info-color) font-semibold'
        "
      >
        {{ row.eta }}
        <span v-if="row.is_minorenne" class="sr-only">, minorenne</span>
      </span>
    </template>
    <template #cell-email="{ row }">
      <StudentsContact :row="row" field="email" />
    </template>
    <template #cell-telefono="{ row }">
      <StudentsContact :row="row" field="telefono" />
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
