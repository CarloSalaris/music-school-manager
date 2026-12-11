<template>
  <Filters :model="instrumentsService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <FiltersField field="attivo" class="w-48" />
  </Filters>
</template>

<script setup>
import instrumentsService from "~/services/instrumentsService";
</script>
