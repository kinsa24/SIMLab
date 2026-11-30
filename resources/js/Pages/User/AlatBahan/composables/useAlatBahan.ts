import { computed, onUnmounted, ref, watch, type Ref } from "vue";
import type { Barang, FilterGroup, PaginatorMeta } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";
import { useServerPagination } from "@/composables/useServerPagination";
import { useUserRoute } from "@/composables/useUserRoute";
import { onRealtimeStok, type StokUpdateItem } from "@/lib/realtimeReload";

// HALAMAN ALAT & BAHAN (mahasiswa)
// search, filter jenis+kategori (multi), dan modal detail barang

export function useAlatBahan(
    barangs: Ref<Barang[]>,
    meta: Ref<PaginatorMeta>,
    filterGroupsServer: Ref<FilterGroup[]>,
    totalSemuaBarang: Ref<number>,
) {
    const to = useUserRoute();

    // --------------------------------------------------------
    // Search & Filter (state diquery string)
    // --------------------------------------------------------

    const query = typeof window !== "undefined"
        ? new URLSearchParams(window.location.search)
        : new URLSearchParams();

    const readIds = (key: string) =>
        query
            .getAll(key)
            .map(Number)
            .filter((n) => !Number.isNaN(n) && n > 0);

    const search = ref(query.get("q") ?? "");
    const filters = ref<Record<string, number[]>>({
        jenis: readIds("jenis"),
        kategori: readIds("kategori"),
    });

    const { currentPage, totalPages, total, perPage, goTo: goToPage, apply } = useServerPagination({
        url: to("alat-bahan"),
        meta: () => meta.value,
        params: () => ({
            q: search.value.trim(),
            jenis: filters.value.jenis,
            kategori: filters.value.kategori,
        }),
    });

    watch([search, filters], () => apply(), { deep: true });

    /** Total hasil filter saat ini (dari meta server) */
    const totalTampil = total;
    /** Total seluruh barang tanpa filter (dikirim server) */
    const totalData = totalSemuaBarang;

    /** Baris halaman aktif — sudah datang dari server */
    const paginatedBarangs = barangs;

    // Satu chip per pilihan yang dicentang, key berbentuk "jenis:3"
    const activeFilters = computed<FilterChip[]>(() => {
        const chips: FilterChip[] = [];
        for (const group of filterGroupsServer.value) {
            const selected = filters.value[group.key] ?? [];
            for (const opt of group.options) {
                if (selected.includes(opt.id)) {
                    chips.push({
                        key: `${group.key}:${opt.id}`,
                        label: opt.label,
                    });
                }
            }
        }
        return chips;
    });

    const removeFilter = (key: string) => {
        const [group, rawId] = key.split(":");
        const id = Number(rawId);
        if (!group || Number.isNaN(id)) return;
        filters.value = {
            ...filters.value,
            [group]: (filters.value[group] ?? []).filter((x) => x !== id),
        };
    };

    const clearAllFilters = () => {
        filters.value = { jenis: [], kategori: [] };
    };

    // --------------------------------------------------------
    // Modal detail barang
    // --------------------------------------------------------

    const showDetailModal = ref(false);
    const selectedDetail = ref<Barang | null>(null);

    const openDetail = (barang: Barang) => {
        selectedDetail.value = barang;
        showDetailModal.value = true;
    };

    // --------------------------------------------------------
    // Stok realtime: perbarui baris halaman ini langsung dari payload event.
    // Tidak ada router.reload / request HTTP. Event sudah digabung 300 ms dan
    // ditunda saat tab tidak aktif oleh realtimeReload.ts.
    // --------------------------------------------------------
    const stopStokRealtime = onRealtimeStok((items: StokUpdateItem[]) => {
        const stokPerBarang = new Map(
            items.map((item) => [
                item.id,
                Math.max(0, item.stok_tersedia - item.dipesan) +
                    Math.max(0, item.stok_bekas - item.dipesan_bekas),
            ]),
        );

        if (
            !paginatedBarangs.value.some((barang) =>
                stokPerBarang.has(barang.id),
            )
        ) {
            return;
        }

        paginatedBarangs.value = paginatedBarangs.value.map((barang) => {
            const stok = stokPerBarang.get(barang.id);

            return stok === undefined ? barang : { ...barang, stok };
        });

        if (selectedDetail.value) {
            const terbaru = paginatedBarangs.value.find(
                (barang) => barang.id === selectedDetail.value?.id,
            );

            if (terbaru) {
                selectedDetail.value = terbaru;
            }
        }
    });

    onUnmounted(stopStokRealtime);

    return {
        search,
        filters,
        filterGroups: filterGroupsServer,
        activeFilters,
        removeFilter,
        clearAllFilters,
        totalTampil,
        totalData,
        paginatedBarangs,
        currentPage,
        totalPages,
        perPage,
        goToPage,
        showDetailModal,
        selectedDetail,
        openDetail,
    };
}
