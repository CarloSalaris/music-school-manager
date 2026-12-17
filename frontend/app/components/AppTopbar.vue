<template>
  <header
    class="flex items-center gap-3 px-4 h-14 border-b border-surface-200 bg-surface-0 dark:border-surface-700 dark:bg-surface-800"
  >
    <!-- Hamburger: toggles the overlay sidebar -->
    <Button
      icon="pi pi-bars"
      text
      rounded
      aria-label="Apri menu"
      @click="uiStore.toggleSidebar()"
    />

    <!-- App title -->
    <NuxtLink to="/">
      <span class="font-semibold text-lg text-surface-900 dark:text-surface-0">
        Music School Manager
      </span>
    </NuxtLink>

    <!-- Right-side actions -->
    <div class="ml-auto flex items-center gap-2">
      <Button
        :icon="isDark ? 'pi pi-sun' : 'pi pi-moon'"
        text
        rounded
        :aria-label="isDark ? 'Attiva tema chiaro' : 'Attiva tema scuro'"
        @click="themeStore.toggle()"
      />

      <template v-if="user">
        <!-- The name opens the account dialog; on small screens only the icon fits -->
        <Button
          text
          rounded
          severity="secondary"
          :aria-label="`Il mio account: ${user.name}`"
          title="Il mio account"
          @click="openAccount"
        >
          <i class="pi pi-user" />
          <span class="hidden sm:inline">{{ user.name }}</span>
        </Button>
        <Button
          icon="pi pi-sign-out"
          text
          rounded
          aria-label="Esci"
          title="Esci"
          @click="onLogout"
        />
      </template>
    </div>
  </header>
</template>

<script setup lang="ts">
import { markRaw } from "vue";
import { storeToRefs } from "pinia";
import usersService from "~/services/usersService";
import UsersForm from "~/components/Users/UsersForm.vue";

const uiStore = useUiStore();
const themeStore = useThemeStore();
const { isDark } = storeToRefs(themeStore);
const authStore = useAuthStore();
const { user } = storeToRefs(authStore);
const modal = useModal();

// Your own account is the Users form, opened on your own record
function openAccount() {
  modal.open({
    id: authStore.user?.id,
    title: "Il mio account",
    service: usersService,
    component: markRaw(UsersForm),
    event: "Users:refreshList",
    // The name shown here comes from the store: reload it after a save
    onClose: ({ action }) => {
      if (action === "submit") authStore.fetchUser();
    },
  });
}

async function onLogout() {
  const confirmed = await useConfirm("Vuoi uscire dall'account?", {
    title: "Esci",
    confirmButtonText: "Esci",
  });
  if (confirmed) await authStore.logout();
}
</script>
