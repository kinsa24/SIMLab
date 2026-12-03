import type { Ref } from "vue";
import type { FeedbackKategori, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

interface FeedbackKategoriForm {
    nama: string;
}

/**
 * CRUD kategori feedback (tab "Kategori"). Paginator memakai param
 * `kategori_page` & `kategori_q` agar tidak bentrok dengan paginator feedback
 * di URL yang sama (pola yang sama dengan FAQ).
 */
export function useFeedbackKategori(
    kategoriList: Ref<FeedbackKategori[]>,
    kategoriMeta: Ref<PaginatorMeta>,
) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<
        FeedbackKategori,
        FeedbackKategoriForm
    >({
        items: kategoriList,
        meta: kategoriMeta,
        url: stafPath("/admin/feedback"),
        searchParam: "kategori_q",
        pageParam: "kategori_page",
        // Pertahankan tab aktif di URL saat mencari/memaginasi kategori.
        extraParams: () => ({ tab: "kategori" }),
        formDefaults: {
            nama: "",
        },
        toForm: (item) => ({
            nama: item.nama,
        }),
        searchFields: (item) => [item.nama],
        urls: {
            store: stafPath("/admin/feedback/kategori"),
            update: (id) => stafPath(`/admin/feedback/kategori/${id}`),
            destroy: (id) => stafPath(`/admin/feedback/kategori/${id}`),
        },
    });

    return {
        kategoriSearch: crud.search,
        kategoriRows: crud.filteredItems,
        kategoriPage: currentPage,
        kategoriTotalPages: totalPages,
        kategoriTotal: total,
        kategoriPerPage: perPage,
        kategoriGoToPage: goToPage,
        kategoriLoading: loading,
        showKategoriModal: crud.showModal,
        kategoriEditing: crud.editing,
        kategoriForm: crud.form,
        openCreateKategori: crud.openCreateModal,
        openEditKategori: crud.openEditModal,
        closeKategoriModal: crud.closeModal,
        submitKategori: crud.submit,
        showKategoriDeleteDialog: crud.showDeleteDialog,
        kategoriToDelete: crud.itemToDelete,
        openKategoriDeleteDialog: crud.openDeleteDialog,
        confirmKategoriDelete: crud.confirmDelete,
    };
}