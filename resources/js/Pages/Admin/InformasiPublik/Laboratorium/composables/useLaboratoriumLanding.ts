import type { Ref } from "vue";
import type { LaboratoriumLandingAdmin } from "@/types/informasiPublik";
import { useClientCrud } from "@/composables/useClientCrud";

export interface LaboratoriumLandingForm {
    nama_lab: string;
    deskripsi: string;
    urutan: number;
    foto: File | null;
    hapus_foto: boolean;
}

export function useLaboratoriumLanding(items: Ref<LaboratoriumLandingAdmin[]>) {
    const { crud, filteredItems, currentPage, totalPages, total, perPage, goToPage, loading } =
        useClientCrud<LaboratoriumLandingAdmin, LaboratoriumLandingForm>({
            items,
            formDefaults: {
                nama_lab: "",
                deskripsi: "",
                urutan: 0,
                foto: null,
                hapus_foto: false,
            },
            toForm: (item) => ({
                nama_lab: item.nama_lab,
                deskripsi: item.deskripsi ?? "",
                urutan: item.urutan,
                foto: null,
                hapus_foto: false,
            }),
            searchFields: (item) => [item.nama_lab, item.deskripsi],
            urls: {
                store: stafPath("/admin/informasi-publik/laboratorium"),
                update: (id) => stafPath(`/admin/informasi-publik/laboratorium/${id}`),
                destroy: (id) => stafPath(`/admin/informasi-publik/laboratorium/${id}`),
            },
            methodSpoofForUpdate: true,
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