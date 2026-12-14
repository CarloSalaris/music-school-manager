<template>
  <Filters :model="enrollmentsService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <FiltersField field="instrument" class="w-48" />
    <FiltersField field="teacher" class="w-56" />
    <FiltersField field="attivo" class="w-40" />
  </Filters>
</template>

<script setup>
import enrollmentsService from "~/services/enrollmentsService";
</script>
