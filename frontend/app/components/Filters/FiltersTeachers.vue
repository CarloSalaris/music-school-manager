<template>
  <Filters :model="teachersService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <FiltersField field="instrument" class="w-56" />
    <FiltersField field="attivo" class="w-48" />
  </Filters>
</template>

<script setup>
import teachersService from "~/services/teachersService";
</script>
