<template>
  <Filters :model="usersService.modelName">
    <FiltersField field="search" class="min-w-64 flex-1" />
    <FiltersField field="role" class="w-48" />
  </Filters>
</template>

<script setup>
import usersService from "~/services/usersService";
</script>
