<template>
  <div class="max-w-5xl mx-auto">
    <h1 class="text-2xl font-bold text-surface-900 dark:text-surface-0 mb-6">
      Dashboard
    </h1>

    <p v-if="!canSeeStudents" class="text-muted-color">
      Nessuna sezione disponibile per il tuo ruolo.
    </p>

    <div v-else-if="loading" class="text-muted-color py-4">
      Caricamento in corso...
    </div>

    <div v-else-if="error" class="text-red-600 py-4">{{ error }}</div>

    <div v-else-if="stats" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <!-- One card per category. The whole card opens the unfiltered list, and
           the counters inside link to the list pre-filtered by status. -->
      <Card
        class="relative cursor-pointer transition-all hover:shadow-md hover:ring-1 hover:ring-emerald-300"
      >
        <template #title>
          <!-- Stretched link: its ::after covers the entire card. Anchors
               can't nest, so the counters below sit above it with z-10. -->
          <NuxtLink
            to="/students"
            class="after:absolute after:inset-0 after:rounded-border focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-primary"
          >
            Allievi
          </NuxtLink>
        </template>
        <template #content>
          <div class="flex items-end gap-8">
            <NuxtLink
              :to="{ path: '/students', query: { attivo: '1' } }"
              class="group relative z-10"
            >
              <div class="text-4xl font-bold">{{ stats.active }}</div>
              <div class="text-sm text-muted-color group-hover:underline">
                Iscritti attivi
              </div>
            </NuxtLink>

            <NuxtLink
              v-if="inactive > 0"
              :to="{ path: '/students', query: { attivo: '0' } }"
              class="group relative z-10"
            >
              <div class="text-4xl font-bold text-yellow-600">
                {{ inactive }}
              </div>
              <div class="text-sm text-yellow-600 group-hover:underline">
                Non attivi
              </div>
            </NuxtLink>
          </div>
        </template>
      </Card>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ layout: "default" });

interface StudentsStats {
  total: number;
  active: number;
}

// Inline fetch for now. Extract to a useDashboardStats() composable once the
// dashboard grows beyond a single endpoint.
const { $fetchApi } = useNuxtApp();

const stats = ref<StudentsStats | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);

// Inactive = enrolled but not active, derived from the two counts.
const inactive = computed(() =>
  stats.value ? stats.value.total - stats.value.active : 0,
);

// Every card here is about students for now
const canSeeStudents = useAuthStore().can("students.view");

onMounted(async () => {
  if (!canSeeStudents) return;
  loading.value = true;
  error.value = null;
  try {
    const res = await $fetchApi.get<{ data: StudentsStats }>("/students/stats");
    stats.value = res.data;
  } catch {
    error.value = "Impossibile caricare le statistiche.";
  } finally {
    loading.value = false;
  }
});
</script>
