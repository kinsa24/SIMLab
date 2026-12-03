import type { Ref } from "vue";
import type { FeedbackPertanyaan } from "@/types/models";
import { useCrudResource } from "@/composables/useCrudResource";

interface PertanyaanForm {
    pertanyaan: string;
}

/**
 * CRUD pertanyaan untuk satu kategori layanan. Daftar pertanyaan per kategori
 * relatif sedikit, jadi pencarian & CRUD diproses di sisi klien (bukan
 * paginator server seperti kategori feedback).
 */
export function useFeedbackPertanyaan(kategoriId: Ref<number>, pertanyaans: Ref<FeedbackPertanyaan[]>) {
    const crud = useCrudResource<FeedbackPertanyaan, PertanyaanForm>({
        items: pertanyaans,
        formDefaults: {
            pertanyaan: "",
        },
        toForm: (item) => ({
            pertanyaan: item.pertanyaan,
        }),
        searchFields: (item) => [item.pertanyaan],
        urls: {
            store: stafPath(`/admin/feedback/kategori/${kategoriId.value}/pertanyaan`),
            update: (id) => stafPath(`/admin/feedback/pertanyaan/${id}`),
            destroy: (id) => stafPath(`/admin/feedback/pertanyaan/${id}`),
        },
    });

    return {
        search: crud.search,
        rows: crud.filteredItems,
        showModal: crud.showModal,
        editing: crud.editing,
        form: crud.form,
        openCreateModal: crud.openCreateModal,
        openEditModal: crud.openEditModal,
        closeModal: crud.closeModal,
        submit: crud.submit,
        showDeleteDialog: crud.showDeleteDialog,
        itemToDelete: crud.itemToDelete,
        openDeleteDialog: crud.openDeleteDialog,
        confirmDelete: crud.confirmDelete,
    };
}