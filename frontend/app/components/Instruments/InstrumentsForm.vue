<template>
  <div v-if="form" class="flex flex-col gap-4">
    <FormGroup
      label="Nome"
      input-id="instruments-nome"
      required
      :error="errors.nome?.[0]"
      :dirty="isFieldDirty('nome')"
    >
      <InputText id="instruments-nome" v-model="form.nome" />
    </FormGroup>

    <FormGroup
      label="Strumento attivo"
      input-id="instruments-attivo"
      inline
      :error="errors.attivo?.[0]"
      :dirty="isFieldDirty('attivo')"
    >
      <Checkbox v-model="form.attivo" binary input-id="instruments-attivo" />
    </FormGroup>
  </div>
</template>

<script setup>
const modalStore = useModalStore();

const form = computed(() => modalStore.form ?? {});
const errors = computed(() => modalStore.error?.errors ?? {});
const isFieldDirty = (field) => modalStore.isFieldDirty(field);
</script>
