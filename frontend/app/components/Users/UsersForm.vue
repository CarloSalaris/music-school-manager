<template>
  <div v-if="form" class="flex flex-col gap-4">
    <FormGroup
      label="Nome"
      input-id="users-name"
      required
      :error="errors.name?.[0]"
      :dirty="isFieldDirty('name')"
    >
      <InputText id="users-name" v-model="form.name" />
    </FormGroup>

    <FormGroup
      label="Email"
      input-id="users-email"
      required
      :error="errors.email?.[0]"
      :dirty="isFieldDirty('email')"
    >
      <InputText id="users-email" v-model="form.email" type="email" />
    </FormGroup>

    <FormGroup
      label="Ruolo"
      input-id="users-role"
      required
      :error="errors.role?.[0]"
      :dirty="isFieldDirty('role')"
    >
      <!-- The label's `for` can't name Select's combobox (a span): name it here -->
      <Select
        v-model="form.role"
        input-id="users-role"
        aria-label="Ruolo"
        :options="roleOptions"
        option-label="label"
        option-value="value"
        :disabled="editsSelf"
      />
      <small v-if="editsSelf" class="text-muted-color">
        Non puoi cambiare il tuo ruolo.
      </small>
    </FormGroup>

    <FormGroup
      label="Password"
      input-id="users-password"
      :required="!form.id"
      :error="errors.password?.[0]"
      :dirty="isFieldDirty('password')"
    >
      <Password
        v-model="form.password"
        input-id="users-password"
        :input-props="{ autocomplete: 'new-password' }"
        :feedback="false"
        toggle-mask
        fluid
      />
      <small v-if="form.id" class="text-muted-color">
        Lascia vuoto per non modificarla.
      </small>
    </FormGroup>
  </div>
</template>

<script setup>
import { roleOptions } from "~/config/roles";

const modalStore = useModalStore();
const authStore = useAuthStore();

// The form reads from the ModalStore — it doesn't know it's inside a modal.
const form = computed(() => modalStore.form ?? {});

// Laravel validation errors from the last failed submit: { field: [messages] }
const errors = computed(() => modalStore.error?.errors ?? {});

// Highlights fields changed from the loaded record (edit only)
const isFieldDirty = (field) => modalStore.isFieldDirty(field);

// The API refuses it too: this only shows it up front
const editsSelf = computed(
  () => !!form.value.id && form.value.id === authStore.user?.id,
);
</script>
