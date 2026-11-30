import type { Ref } from "vue";
import type { FaqKategori, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

interface FaqKategoriForm {
    nama: string;
}

export function useFaqKategori(
    kategoriList: Ref<FaqKategori[]>,
    kategoriMeta: Ref<PaginatorMeta>,
) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<FaqKategori, FaqKategoriForm>({
        items: kategoriList,
        meta: kategoriMeta,
        url: stafPath("/admin/faq"),
        searchParam: "kategori_q",
        pageParam: "kategori_page",
        formDefaults: {
            nama: "",
        },
        toForm: (item) => ({
            nama: item.nama,
        }),
        searchFields: (item) => [item.nama],
        urls: {
            store: stafPath("/admin/faq/kategori"),
            update: (id) => stafPath(`/admin/faq/kategori/${id}`),
            destroy: (id) => stafPath(`/admin/faq/kategori/${id}`),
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
