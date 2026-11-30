import type { Ref } from "vue";
import type { Satuan, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

export type { Satuan };

interface SatuanForm {
    nama_satuan: string;
}

export function useSatuan(satuans: Ref<Satuan[]>, meta: Ref<PaginatorMeta>) {
    const { crud, currentPage, totalPages, total, perPage, goToPage, loading } = useMasterCrud<Satuan, SatuanForm>({
        items: satuans,
        meta,
        url: stafPath("/admin/satuan"),
        formDefaults: {
            nama_satuan: "",
        },
        toForm: (item) => ({
            nama_satuan: item.nama_satuan,
        }),
        searchFields: (item) => [item.nama_satuan],
        urls: {
            store: stafPath("/admin/satuan"),
            update: (id) => stafPath(`/admin/satuan/${id}`),
            destroy: (id) => stafPath(`/admin/satuan/${id}`),
        },
    });

    return {
        ...crud,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}
