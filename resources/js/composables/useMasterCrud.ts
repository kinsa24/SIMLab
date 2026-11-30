import { watch, type Ref } from "vue";
import type { PaginatorMeta } from "@/types/models";
import { useCrudResource, type CrudResourceConfig } from "@/composables/useCrudResource";
import { useServerPagination } from "@/composables/useServerPagination";

export interface MasterCrudConfig<T extends { id: number }, F extends Record<string, any>>
    extends Omit<CrudResourceConfig<T, F>, "serverSide"> {
    /** Meta paginator props halaman — sumber kebenaran halaman aktif */
    meta: Ref<PaginatorMeta>;
    /** Path halaman list tanpa query, dipakai `useServerPagination` */
    url: string;
    /** Nama query param halaman (untuk halaman dengan 2 paginator di 1 URL) */
    pageParam?: string;
    /** Query tambahan di luar ?q= (dipanggil ulang setiap navigasi) */
    extraParams?: () => Record<string, string | number>;
}

export function useMasterCrud<T extends { id: number }, F extends Record<string, any>>(
    config: MasterCrudConfig<T, F>,
) {
    const { meta, url, pageParam, extraParams, ...crudConfig } = config;

    const crud = useCrudResource<T, F>({ ...crudConfig, serverSide: true });

    const searchParam = crudConfig.searchParam ?? "q";

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply, loading } = useServerPagination({
        url,
        meta: () => meta.value,
        pageParam,
        params: () => ({
            [searchParam]: crud.search.value.trim(),
            ...(extraParams?.() ?? {}),
        }),
    });

    watch(crud.search, () => apply());

    return { crud, currentPage, totalPages, total, perPage, goToPage, apply, loading };
}
