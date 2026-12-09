<template>
  <div
    class="min-h-screen flex items-center justify-center p-6 bg-surface-50 dark:bg-surface-900"
  >
    <Card class="w-full max-w-sm">
      <template #title>Music School Manager</template>
      <template #subtitle>Accedi per continuare</template>
      <template #content>
        <form class="flex flex-col gap-4" @submit.prevent="onSubmit">
          <FormGroup
            label="Email"
            input-id="login-email"
            :error="errors.email?.[0]"
          >
            <InputText
              id="login-email"
              v-model="form.email"
              type="email"
              autocomplete="username"
              autofocus
              fluid
            />
          </FormGroup>

          <FormGroup
            label="Password"
            input-id="login-password"
            :error="errors.password?.[0]"
          >
            <Password
              v-model="form.password"
              input-id="login-password"
              :input-props="{ autocomplete: 'current-password' }"
              :feedback="false"
              toggle-mask
              fluid
            />
          </FormGroup>

          <Button type="submit" label="Accedi" :loading="loading" />
        </form>
      </template>
    </Card>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: false,
  public: true,
});

const auth = useAuthStore();
const route = useRoute();

const form = reactive({
  email: "",
  password: "",
});
const errors = ref<Record<string, string[]>>({});
const loading = ref(false);

// Internal paths only: a crafted link must not send the user to another site
function redirectTarget() {
  const target = route.query.redirect;
  return typeof target === "string" &&
    target.startsWith("/") &&
    !target.startsWith("//")
    ? target
    : "/";
}

async function onSubmit() {
  loading.value = true;
  errors.value = {};
  try {
    await auth.login(form);
    await navigateTo(redirectTarget());
  } catch (e) {
    const err = e as {
      errors?: Record<string, string[]>;
      error?: string;
    };
    if (err.errors) errors.value = err.errors;
    else toastError(err.error ?? "Accesso non riuscito.");
  } finally {
    loading.value = false;
  }
}
</script>
