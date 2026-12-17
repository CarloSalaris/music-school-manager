import type { RouteLocationRaw } from "vue-router";

/** GET /dashboard: each section is there only for whoever may read it */
export interface Dashboard {
  /** The whole school, one count per resource the role may view */
  school?: {
    students?: { active: number; inactive: number };
    enrollments?: { active: number };
    teachers?: { active: number };
  };
  /** Active students the office should look at */
  checks?: {
    students_without_enrollment: number;
    minors_without_referente: number;
  };
  /** The user's own teacher record, if they teach */
  teaching?:
    | { linked: false }
    | {
        linked: true;
        teacher_id: number;
        students: number;
        instruments: { id: number; nome: string; students: number }[];
      };
}

/** A number on a DashboardCard, linking to the list it counts */
export interface DashboardCounter {
  value: number;
  label: string;
  to: RouteLocationRaw;
}

export const useDashboard = () => {
  const { $fetchApi } = useNuxtApp();

  const dashboard = ref<Dashboard | null>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);

  const fetchDashboard = async () => {
    loading.value = true;
    error.value = null;
    try {
      const res = await $fetchApi.get<{ data: Dashboard }>("/dashboard");
      dashboard.value = res.data;
    } catch {
      error.value = "Impossibile caricare la dashboard.";
    } finally {
      loading.value = false;
    }
  };

  return {
    dashboard,
    loading,
    error,
    fetchDashboard,
  };
};
