import { computed, ref, watch, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import { useServerPagination } from "@/composables/useServerPagination";
import type { Feedback, FeedbackKategori, PaginatorMeta } from "@/types/models";

export type FeedbackTab = "feedback" | "kategori";

/**
 * Logika tab "Feedback" halaman admin: pencarian + filter kategori dengan
 * paginasi server. Riwayat feedback bersifat read-only, jadi tidak ada mesin
 * CRUD di sini.
 *
 * Tab aktif disimpan di query `?tab=kategori` supaya tombol Back browser
 * kembali ke tab yang benar (mis. dari halaman kelola pertanyaan).
 */
export function useFeedback(
    feedbacks: Ref<Feedback[]>,
    feedbackMeta: Ref<PaginatorMeta>,
    kategoriAll: Ref<FeedbackKategori[]>,
) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const activeTab = ref<FeedbackTab>(query.get("tab") === "kategori" ? "kategori" : "feedback");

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
            tab: activeTab.value === "kategori" ? "kategori" : undefined,
        }),
    });

    watch([search, filterKategori], () => apply());

    /**
     * Ganti tab + catat di URL (replace) supaya state tab ikut tersimpan di
     * riwayat browser. `preserveState` mencegah halaman dibangun ulang.
     */
    function setActiveTab(tab: FeedbackTab): void {
        if (tab === activeTab.value) {
            return;
        }

        activeTab.value = tab;

        router.get(
            stafPath("/admin/feedback"),
            tab === "kategori" ? { tab: "kategori" } : {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return {
        activeTab,
        setActiveTab,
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