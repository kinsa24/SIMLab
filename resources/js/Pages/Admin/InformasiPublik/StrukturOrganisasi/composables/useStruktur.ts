import type { Ref } from "vue";
import type { StrukturAdmin } from "@/types/informasiPublik";
import { useClientCrud } from "@/composables/useClientCrud";

export interface StrukturForm {
    nama: string;
    jabatan: string;
    urutan: number;
    foto: File | null;
}

export function useStruktur(strukturOrganisasis: Ref<StrukturAdmin[]>) {
    const { crud, filteredItems, currentPage, totalPages, total, perPage, goToPage, loading } =
        useClientCrud<StrukturAdmin, StrukturForm>({
            items: strukturOrganisasis,
            formDefaults: {
                nama: "",
                jabatan: "",
                urutan: 0,
                foto: null,
            },
            toForm: (item) => ({
                nama: item.nama,
                jabatan: item.jabatan,
                urutan: item.urutan,
                foto: null,
            }),
            searchFields: (item) => [item.nama, item.jabatan],
            methodSpoofForUpdate: true,
            urls: {
                store: stafPath("/admin/informasi-publik/struktur-organisasi"),
                update: (id) => stafPath(`/admin/informasi-publik/struktur-organisasi/${id}`),
                destroy: (id) => stafPath(`/admin/informasi-publik/struktur-organisasi/${id}`),
            },
        });

    return {
        ...crud,
        filteredItems,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}