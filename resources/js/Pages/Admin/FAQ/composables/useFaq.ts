import { computed, ref, watch, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import { useCrudResource } from "@/composables/useCrudResource";
import { useServerPagination } from "@/composables/useServerPagination";
import type { Faq, FaqKategori, PaginatorMeta } from "@/types/models";

interface FaqForm {
    faq_kategori_id: number | "";
    pertanyaan: string;
    jawaban: string;
    is_aktif: boolean;
}

export type FaqTab = "faq" | "kategori" | "kontak";

export function useFaq(
    faqs: Ref<Faq[]>,
    faqMeta: Ref<PaginatorMeta>,
    kategoriAll: Ref<FaqKategori[]>,
) {
    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const activeTab = ref<FaqTab>("faq");
    const filterKategoriRaw = query.get("kategori") ?? "";
    const filterKategori = ref<number | string>(
        filterKategoriRaw !== "" && !Number.isNaN(Number(filterKategoriRaw))
            ? Number(filterKategoriRaw)
            : "",
    );

    const faqCrud = useCrudResource<Faq, FaqForm>({
        items: faqs,
        serverSide: true,
        formDefaults: {
            faq_kategori_id: "",
            pertanyaan: "",
            jawaban: "",
            is_aktif: true,
        },
        toForm: (item) => ({
            faq_kategori_id: item.faq_kategori_id,
            pertanyaan: item.pertanyaan,
            jawaban: item.jawaban,
            is_aktif: item.is_aktif,
        }),
        searchFields: (item) => [item.pertanyaan, item.jawaban, item.kategori?.nama ?? ""],
        urls: {
            store: stafPath("/admin/faq"),
            update: (id) => stafPath(`/admin/faq/${id}`),
            destroy: (id) => stafPath(`/admin/faq/${id}`),
        },
    });

    // Opsi kategori dipakai filter tabel FAQ dan form pilih kategori di modal FAQ.
    const kategoriOptions = computed(() =>
        kategoriAll.value.map((kategori) => ({
            id: kategori.id,
            label: kategori.nama,
        })),
    );

    const {
        currentPage: faqPage,
        totalPages: faqTotalPages,
        total: faqTotal,
        perPage: faqPerPage,
        goTo: faqGoToPage,
        apply: faqApply,
        loading: faqLoading,
    } = useServerPagination({
        url: stafPath("/admin/faq"),
        meta: () => faqMeta.value,
        params: () => ({
            q: faqCrud.search.value.trim(),
            kategori: filterKategori.value,
        }),
    });

    watch(faqCrud.search, () => faqApply());
    watch(filterKategori, () => faqApply());

    const toggleStatus = (faq: Faq) => {
        router.post(stafPath(`/admin/faq/${faq.id}/toggle`));
    };

    return {
        activeTab,
        filterKategori,
        kategoriOptions,
        faqSearch: faqCrud.search,
        faqRows: faqCrud.filteredItems,
        faqPage,
        faqTotalPages,
        faqTotal,
        faqPerPage,
        faqGoToPage,
        faqLoading,
        showFaqModal: faqCrud.showModal,
        faqEditing: faqCrud.editing,
        faqForm: faqCrud.form,
        openCreateFaq: faqCrud.openCreateModal,
        openEditFaq: faqCrud.openEditModal,
        closeFaqModal: faqCrud.closeModal,
        submitFaq: faqCrud.submit,
        showFaqDeleteDialog: faqCrud.showDeleteDialog,
        faqToDelete: faqCrud.itemToDelete,
        openFaqDeleteDialog: faqCrud.openDeleteDialog,
        confirmFaqDelete: faqCrud.confirmDelete,
        toggleStatus,
    };
}
