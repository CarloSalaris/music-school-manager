// Every page needs a signed-in user, except those with `public: true` in
// definePageMeta (the login page). A page with `permission` in its meta also
// needs that permission. The API enforces both anyway: this only routes.
export default defineNuxtRouteMiddleware(async (to) => {
  const auth = useAuthStore();
  if (!auth.checked) await auth.fetchUser();

  if (to.meta.public) {
    return auth.isAuthenticated ? navigateTo("/") : undefined;
  }

  if (!auth.isAuthenticated) {
    // Back to the requested page after login (deep links included)
    const query = to.fullPath === "/" ? {} : { redirect: to.fullPath };
    return navigateTo({
      path: "/login",
      query,
    });
  }

  if (to.meta.permission && !auth.can(to.meta.permission)) {
    return navigateTo("/");
  }
});
