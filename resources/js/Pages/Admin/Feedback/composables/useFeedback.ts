import { computed, ref, watch, type Ref } from "vue";
import { useServerPagination } from "@/composables/useServerPagination";
import type { Feedback, FeedbackKategori, PaginatorMeta } from "@/types/models";

export type FeedbackTab = "feedback" | "kategori";

/**
 * Logika tab "Feedback" halaman admin: pencarian + filter kategori dengan
 * paginasi server. Riwayat feedback bersifat read-only, jadi tidak ada mesin
 * CRUD di sini.
 */
export function useFeedback(
    feedbacks: Ref<Feedback[]>,
    feedbackMeta: Ref<PaginatorMeta>,
    kategoriAll: Ref<FeedbackKategori[]>,
) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const activeTab = ref<FeedbackTab>("feedback");

    const filterKategoriRaw = query.get("kategori") ?? "";
    const filterKategori = ref<number | string>(
        filterKategoriRaw !== "" && !Number.isNaN(Number(filterKategoriRaw))
            ? Number(filterKategoriRaw)
            : "",
    );

    const search = ref(query.get("q") ?? "");

    // FilterDropdown memakai bentuk { id, label }.
    const kategoriOptions = computed(() =>
        kategoriAll.value.map((kategori) => ({ id: kategori.id, label: kategori.nama })),
    );

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url: stafPath("/admin/feedback"),
        meta: () => feedbackMeta.value,
        params: () => ({
            q: search.value.trim(),
            kategori: filterKategori.value,
        }),
    });

    watch([search, filterKategori], () => apply());

    return {
        activeTab,
        search,
        filterKategori,
        kategoriOptions,
        rows: feedbacks,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}
