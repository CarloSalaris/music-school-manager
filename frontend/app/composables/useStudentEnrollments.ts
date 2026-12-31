import type { Row } from "~/types/serviceInterface";

/**
 * One student's enrollments the user may see: active ones first, then the
 * latest. None, without a request, for a new student (no id).
 */
export const useStudentEnrollments = (studentId?: number) => {
  const { $fetchApi } = useNuxtApp();

  const enrollments = ref<Row[]>([]);
  const loading = ref(false);
  const error = ref<string | null>(null);

  const fetchEnrollments = async () => {
    if (!studentId) return;
    loading.value = true;
    error.value = null;
    try {
      const res = await $fetchApi.get<{ data: Row[] }>("/enrollments", {
        params: {
          filters: { student: { value: studentId, relative: "equals" } },
          sort: "data_inizio",
          direction: "DESC",
          limit: 100,
        },
      });
      enrollments.value = res.data.sort(
        (a, b) => Number(b.attivo) - Number(a.attivo),
      );
    } catch {
      error.value = "Impossibile caricare le iscrizioni.";
    } finally {
      loading.value = false;
    }
  };

  return {
    enrollments,
    loading,
    error,
    fetchEnrollments,
  };
};
