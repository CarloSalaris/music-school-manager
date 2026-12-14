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
        :options="lookupStore.options('roles')"
        option-label="label"
        option-value="value"
        :disabled="editsSelf"
      />
      <small v-if="editsSelf" class="text-muted-color">
        Non puoi cambiare il tuo ruolo.
      </small>
    </FormGroup>

    <!-- Which teacher an insegnante account is: set by an admin, never on yourself -->
    <FormGroup
      v-if="showTeacher"
      label="Scheda insegnante"
      input-id="users-teacher"
      :error="errors.teacher_id?.[0]"
      :dirty="isFieldDirty('teacher_id')"
    >
      <Select
        v-model="form.teacher_id"
        input-id="users-teacher"
        aria-label="Scheda insegnante"
        :options="lookupStore.options('teachers')"
        option-label="label"
        option-value="value"
        placeholder="Nessuna"
        filter
        show-clear
      />
    </FormGroup>

    <!-- A new user gets a password right away; an existing one keeps theirs
         unless asked -->
    <Button
      v-if="form.id"
      type="button"
      class="self-start"
      icon="pi pi-key"
      :label="changingPassword ? 'Non cambiare la password' : 'Cambia password'"
      size="small"
      text
      :aria-expanded="changingPassword"
      aria-controls="users-password-section"
      @click="changingPassword = !changingPassword"
    />

    <FormGroup
      v-if="needsCurrentPassword"
      label="Password attuale"
      input-id="users-current-password"
      required
      :error="errors.current_password?.[0]"
    >
      <Password
        v-model="form.current_password"
        input-id="users-current-password"
        :input-props="{ autocomplete: 'current-password' }"
        :feedback="false"
        toggle-mask
        fluid
      />
      <small class="text-muted-color">
        Serve per cambiare email o password.
      </small>
    </FormGroup>

    <div
      v-if="!form.id || changingPassword"
      id="users-password-section"
      class="flex flex-col gap-4"
    >
      <FormGroup
        :label="form.id ? 'Nuova password' : 'Password'"
        input-id="users-password"
        required
        :error="errors.password?.[0]"
      >
        <Password
          v-model="form.password"
          input-id="users-password"
          :input-props="{ autocomplete: 'new-password' }"
          :feedback="false"
          toggle-mask
          fluid
        />
      </FormGroup>

      <FormGroup
        :label="form.id ? 'Ripeti la nuova password' : 'Ripeti la password'"
        input-id="users-password-confirmation"
        required
      >
        <Password
          v-model="form.password_confirmation"
          input-id="users-password-confirmation"
          :input-props="{ autocomplete: 'new-password' }"
          :feedback="false"
          toggle-mask
          fluid
        />
      </FormGroup>
    </div>
  </div>
</template>

<script setup>
const modalStore = useModalStore();
const authStore = useAuthStore();
const lookupStore = useLookupStore();

lookupStore.load(["roles"]);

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

const showTeacher = computed(
  () => form.value.role === "insegnante" && !editsSelf.value,
);
// Loaded only when shown: whoever edits their own account may not list teachers
watch(
  showTeacher,
  (show) => {
    if (show) lookupStore.load(["teachers"]);
  },
  { immediate: true },
);
// Only an insegnante account has one (the API refuses it otherwise)
watch(
  () => form.value.role,
  (role) => {
    if (role !== "insegnante") form.value.teacher_id = null;
  },
);

// The password fields of an existing user stay hidden until asked for
const changingPassword = ref(false);

// Whoever edits their own account proves who they are to change the login
const needsCurrentPassword = computed(
  () => editsSelf.value && (changingPassword.value || isFieldDirty("email")),
);

// What was typed in a field that goes away must not be sent, nor count as a change
watch(changingPassword, (changing) => {
  if (!changing) form.value.password = form.value.password_confirmation = "";
});
watch(needsCurrentPassword, (needed) => {
  if (!needed) form.value.current_password = "";
});
</script>
