/**
 * AuthStore — the signed-in user and what their role may do.
 *
 * The session itself is an httpOnly cookie (Sanctum SPA mode): the store holds
 * no secret and isn't persisted. On page load the route middleware calls
 * `fetchUser()` once to ask the API who is signed in.
 */
import { defineStore } from "pinia";

interface AuthUser {
  id: number;
  name: string;
  email: string;
  role: string;
  // "<resource>.<action>", e.g. "students.delete" (from the backend's Role enum)
  permissions: string[];
}

interface Credentials {
  email: string;
  password: string;
}

interface PasswordChange {
  current_password: string;
  password: string;
  password_confirmation: string;
}

export const useAuthStore = defineStore("AuthStore", {
  state: () => ({
    user: null as AuthUser | null,
    // fetchUser has run since the page loaded
    checked: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.user,
    userRole: (state) => state.user?.role ?? "",
    // Only hides what the role can't use: the API enforces it anyway
    can: (state) => (permission: string) =>
      state.user?.permissions.includes(permission) ?? false,
  },

  actions: {
    async fetchUser() {
      try {
        const res = await useNuxtApp().$fetchApi.get<{ data: AuthUser }>(
          "/user",
        );
        this.user = res.data;
      } catch {
        this.user = null;
      } finally {
        this.checked = true;
      }
    },

    // Rejects with the API error: `errors` (422) or `error`
    async login(credentials: Credentials) {
      const { $fetchApi } = useNuxtApp();
      // Sets the XSRF-TOKEN cookie, which the login POST must echo back
      await $fetchApi.get("/sanctum/csrf-cookie");
      const res = await $fetchApi.post<{ data: AuthUser }>(
        "/login",
        credentials,
      );
      this.user = res.data;
    },

    // Rejects with the API error (`errors` on a 422, e.g. a wrong current password)
    async changePassword(passwords: PasswordChange) {
      await useNuxtApp().$fetchApi.put("/user/password", passwords);
    },

    async logout() {
      try {
        await useNuxtApp().$fetchApi.post("/logout");
      } catch {
        // The session was already gone: nothing left to end
      }
      this.user = null;
      await navigateTo("/login");
    },

    // The API answered 401/419: the session ended (expired or logged out elsewhere)
    sessionExpired(message?: string) {
      // Not signed in yet: the route middleware sends the user to the login page
      if (!this.user) return;
      this.user = null;
      // Shown while the page changes to /login: kept across the URL change
      // (vue3-toastify clears toasts on it by default) and for longer
      toastWarning(message ?? "Sessione scaduta: accedi di nuovo.", {
        autoClose: 5000,
        clearOnUrlChange: false,
      });
      navigateTo("/login");
    },
  },
});
