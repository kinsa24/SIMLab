import { ref, watch, type Ref } from "vue";
import type { Inventaris, PaginatorMeta } from "@/types/models";
import { useMasterCrud } from "@/composables/useMasterCrud";

export type { Inventaris };

interface InventarisForm {
    kode_barang: string;
    nup: string;
    nama_barang: string;
    merk_tipe: string;
    tahun_perolehan: string | number;
    jumlah: string | number;
    laboratorium_id: number | string;
    kondisi: string;
    keterangan: string;
    foto: File | null;
    hapus_foto: boolean;
}

export function useInventaris(
    inventaris: Ref<Inventaris[]>,
    meta: Ref<PaginatorMeta>,
) {
    // Init filter dari URL (?laboratorium= & ?kondisi=) agar refresh tetap terfilter
    const urlQuery = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const filterLaboratorium = ref<number | string>(urlQuery.get("laboratorium") ?? "");
    const filterKondisi = ref<string>(urlQuery.get("kondisi") ?? "");

    const { crud, currentPage, totalPages, total, perPage, goToPage, apply, loading } = useMasterCrud<Inventaris, InventarisForm>({
        items: inventaris,
        meta,
        url: stafPath("/admin/inventaris"),
        formDefaults: {
            kode_barang: "",
            nup: "",
            nama_barang: "",
            merk_tipe: "",
            tahun_perolehan: "",
            jumlah: 1,
            laboratorium_id: "",
            kondisi: "",
            keterangan: "",
            foto: null,
            hapus_foto: false,
        },
        toForm: (item) => ({
            kode_barang: item.kode_barang ?? "",
            nup: item.nup ?? "",
            nama_barang: item.nama_barang,
            merk_tipe: item.merk_tipe ?? "",
            tahun_perolehan: item.tahun_perolehan,
            jumlah: item.jumlah,
            laboratorium_id: item.laboratorium_id,
            kondisi: item.kondisi,
            keterangan: item.keterangan ?? "",
            foto: null,
            hapus_foto: false,
        }),
        // Pencarian + filter diproses server side (?q=, ?laboratorium=, ?kondisi=).
        searchFields: () => [],
        extraParams: () => ({
            laboratorium: filterLaboratorium.value,
            kondisi: filterKondisi.value,
        }),
        urls: {
            store: stafPath("/admin/inventaris"),
            update: (id) => stafPath(`/admin/inventaris/${id}`),
            destroy: (id) => stafPath(`/admin/inventaris/${id}`),
        },
        methodSpoofForUpdate: true,
    });

    watch([filterLaboratorium, filterKondisi], () => apply());

    return {
        ...crud,
        filterLaboratorium,
        filterKondisi,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}
