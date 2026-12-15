<template>
  <span
    v-if="value && row.contatto_referente"
    v-tooltip.top="referente"
    class="inline-flex items-center gap-1.5"
  >
    <i class="pi pi-user text-xs text-muted-color" aria-hidden="true" />
    {{ value }}
    <span class="sr-only">({{ referente }})</span>
  </span>
  <template v-else>{{ value }}</template>
</template>

<script setup>
// One contact cell of the students list: the student's own email or phone,
// or the referente's when the school contacts them (contatto_referente)
const props = defineProps({
  row: {
    type: Object,
    required: true,
  },
  // "email" or "telefono"
  field: {
    type: String,
    required: true,
  },
});

const value = computed(
  () =>
    props.row[
      props.row.contatto_referente ? `referente_${props.field}` : props.field
    ],
);

// "Referente: Maria Rossi (madre)", with whatever parts are filled in
const referente = computed(() => {
  const { referente_nome, referente_cognome, referente_relazione } = props.row;
  const name = [referente_nome, referente_cognome].filter(Boolean).join(" ");
  const relation = referente_relazione ? `(${referente_relazione})` : "";
  const who = [name, relation].filter(Boolean).join(" ");
  return who ? `Referente: ${who}` : "Referente";
});
</script>
