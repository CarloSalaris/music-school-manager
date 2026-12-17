<template>
  <Filters :model="studentsService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <FiltersField field="attivo" class="w-48" />

    <template #advanced>
      <FiltersField field="is_minorenne" />
      <FiltersField field="eta" />
      <FiltersField field="iscrizione_attiva" />
      <FiltersField field="contatto_referente" />
    </template>
  </Filters>
</template>

<script setup>
import studentsService from "~/services/studentsService";
</script>
