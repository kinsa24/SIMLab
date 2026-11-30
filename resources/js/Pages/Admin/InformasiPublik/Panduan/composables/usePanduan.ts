import type { Ref } from "vue";
import type { PanduanAdmin } from "@/types/informasiPublik";
import { useClientCrud } from "@/composables/useClientCrud";

export interface PanduanForm {
    judul: string;
    urutan: number;
    file: File | null;
    hapus_file: boolean;
}

export function usePanduan(panduans: Ref<PanduanAdmin[]>) {
    const { crud, filteredItems, currentPage, totalPages, total, perPage, goToPage, loading } =
        useClientCrud<PanduanAdmin, PanduanForm>({
            items: panduans,
            formDefaults: {
                judul: "",
                urutan: 0,
                file: null,
                hapus_file: false,
            },
            toForm: (item) => ({
                judul: item.judul,
                urutan: item.urutan,
                file: null,
                hapus_file: false,
            }),
            searchFields: (item) => [item.judul],
            urls: {
                store: stafPath("/admin/informasi-publik/panduan"),
                update: (id) => stafPath(`/admin/informasi-publik/panduan/${id}`),
                destroy: (id) => stafPath(`/admin/informasi-publik/panduan/${id}`),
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