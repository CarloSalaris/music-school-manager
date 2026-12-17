<template>
  <div class="max-w-5xl mx-auto flex flex-col gap-8">
    <h1 class="text-2xl font-bold text-surface-900 dark:text-surface-0">
      Dashboard
    </h1>

    <div v-if="loading" class="text-muted-color">Caricamento in corso...</div>

    <Message v-else-if="error" severity="error">{{ error }}</Message>

    <template v-else-if="dashboard">
      <p v-if="isEmpty" class="text-muted-color">
        Nessuna sezione disponibile per il tuo ruolo.
      </p>

      <section v-if="schoolCards.length" aria-labelledby="dashboard-school">
        <h2 id="dashboard-school" :class="headingClass">La scuola</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <DashboardCard
            v-for="card in schoolCards"
            :key="card.title"
            v-bind="card"
          />
        </div>
      </section>

      <section v-if="teaching" aria-labelledby="dashboard-teaching">
        <h2 id="dashboard-teaching" :class="headingClass">Sezione personale</h2>
        <DashboardCard
          v-if="teaching.linked"
          title="I miei allievi"
          :to="myEnrollments(teaching.teacher_id)"
          :counters="teachingCounters"
        />
        <Message v-else severity="info">
          Il tuo account non è ancora collegato a una scheda insegnante: chiedi
          all'amministrazione.
        </Message>
      </section>

      <section v-if="checkCounters" aria-labelledby="dashboard-checks">
        <h2 id="dashboard-checks" :class="headingClass">Da verificare</h2>
        <DashboardCard
          v-if="checkCounters.length"
          :counters="checkCounters"
          warn
        />
        <p v-else class="text-muted-color">Niente da verificare.</p>
      </section>
    </template>
  </div>
</template>

<script setup lang="ts">
import type { DashboardCounter } from "~/composables/useDashboard";

definePageMeta({ layout: "default" });

const { dashboard, loading, error, fetchDashboard } = useDashboard();
onMounted(fetchDashboard);

const headingClass = "text-lg font-semibold mb-3";

const isEmpty = computed(
  () =>
    !dashboard.value?.school &&
    !dashboard.value?.checks &&
    !dashboard.value?.teaching,
);

// Every number links to the list it counts, filtered the same way
const schoolCards = computed(() => {
  const school = dashboard.value?.school;
  const cards: { title: string; to: string; counters: DashboardCounter[] }[] =
    [];
  if (school?.students) {
    cards.push({
      title: "Allievi",
      to: "/students",
      counters: [
        {
          value: school.students.active,
          label: "Attivi",
          to: { path: "/students", query: { attivo: "1" } },
        },
        {
          value: school.students.inactive,
          label: "Non attivi",
          to: { path: "/students", query: { attivo: "0" } },
        },
      ],
    });
  }
  if (school?.enrollments) {
    cards.push({
      title: "Iscrizioni",
      to: "/enrollments",
      counters: [
        {
          value: school.enrollments.active,
          label: "Attive",
          to: { path: "/enrollments", query: { attivo: "1" } },
        },
      ],
    });
  }
  if (school?.teachers) {
    cards.push({
      title: "Insegnanti",
      to: "/teachers",
      counters: [
        {
          value: school.teachers.active,
          label: "Attivi",
          to: { path: "/teachers", query: { attivo: "1" } },
        },
      ],
    });
  }
  return cards;
});

const teaching = computed(() => dashboard.value?.teaching);

// The same link for every role: an insegnante's list drops the teacher and
// status params, it holds only their active enrollments anyway
const myEnrollments = (
  teacherId: number,
  query: Record<string, string> = {},
) => ({
  path: "/enrollments",
  query: {
    teacher: String(teacherId),
    attivo: "1",
    ...query,
  },
});

const teachingCounters = computed((): DashboardCounter[] => {
  const t = teaching.value;
  if (!t?.linked) return [];
  return [
    {
      value: t.students,
      label: "In tutto",
      to: myEnrollments(t.teacher_id),
    },
    ...t.instruments.map((instrument) => ({
      value: instrument.students,
      label: instrument.nome,
      to: myEnrollments(t.teacher_id, { instrument: String(instrument.id) }),
    })),
  ];
});

// Only what needs a look: a zero is not listed
const checkCounters = computed((): DashboardCounter[] | null => {
  const checks = dashboard.value?.checks;
  if (!checks) return null;
  const counters: DashboardCounter[] = [
    {
      value: checks.students_without_enrollment,
      label: "Allievi attivi senza iscrizione attiva",
      to: {
        path: "/students",
        query: { attivo: "1", iscrizione_attiva: "0" },
      },
    },
    {
      value: checks.minors_without_referente,
      label: "Minorenni senza contatto del referente",
      to: {
        path: "/students",
        query: { attivo: "1", is_minorenne: "1", contatto_referente: "0" },
      },
    },
  ];
  return counters.filter((counter) => counter.value > 0);
});
</script>
