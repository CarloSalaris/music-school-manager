<template>
  <Dialog
    v-model:visible="visible"
    modal
    header="Cambia password"
    :style="{ width: '25rem', maxWidth: '95vw' }"
    @hide="reset"
  >
    <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
      <FormGroup
        label="Password attuale"
        input-id="account-current-password"
        required
        :error="errors.current_password?.[0]"
      >
        <Password
          v-model="form.current_password"
          input-id="account-current-password"
          :input-props="{ autocomplete: 'current-password', autofocus: true }"
          :feedback="false"
          toggle-mask
          fluid
        />
      </FormGroup>

      <FormGroup
        label="Nuova password"
        input-id="account-new-password"
        required
        :error="errors.password?.[0]"
      >
        <Password
          v-model="form.password"
          input-id="account-new-password"
          :input-props="{ autocomplete: 'new-password' }"
          :feedback="false"
          toggle-mask
          fluid
        />
      </FormGroup>

      <FormGroup
        label="Ripeti la nuova password"
        input-id="account-password-confirmation"
        required
      >
        <Password
          v-model="form.password_confirmation"
          input-id="account-password-confirmation"
          :input-props="{ autocomplete: 'new-password' }"
          :feedback="false"
          toggle-mask
          fluid
        />
      </FormGroup>

      <div class="flex justify-end gap-2">
        <Button
          type="button"
          label="Annulla"
          severity="secondary"
          text
          @click="visible = false"
        />
        <Button type="submit" label="Conferma" :loading="loading" />
      </div>
    </form>
  </Dialog>
</template>

<script setup lang="ts">
// The signed-in user changes their own password (topbar). Not an entity form:
// it has no record to load, so it doesn't go through useModal.
const visible = defineModel<boolean>("visible", { default: false });

const auth = useAuthStore();

const emptyForm = () => ({
  current_password: "",
  password: "",
  password_confirmation: "",
});
const form = reactive(emptyForm());
const errors = ref<Record<string, string[]>>({});
const loading = ref(false);

function reset() {
  Object.assign(form, emptyForm());
  errors.value = {};
}

async function onSubmit() {
  loading.value = true;
  errors.value = {};
  try {
    await auth.changePassword(form);
    toastSuccess("Password aggiornata");
    visible.value = false;
  } catch (e) {
    const err = e as {
      errors?: Record<string, string[]>;
      error?: string;
    };
    if (err.errors) errors.value = err.errors;
    else toastError(err.error ?? "Impossibile cambiare la password.");
  } finally {
    loading.value = false;
  }
}
</script>
