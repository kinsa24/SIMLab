import { computed, ref } from "vue";
import { usePagination } from "@/composables/usePagination";
import type { FilterGroup, FilterOption, Pengadaan } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";
import { formatTanggal } from "@/utils/date";

export function useDetailPengadaan(pengadaan: Pengadaan) {
    const search = ref("");
    const filters = ref<Record<string, number[]>>({ jenis: [], kategori: [], laboratorium: [] });

    // Opsi filter dibangun dari item pengadaan ini (setara filterGroups dari
    // server di Master Data Barang), lengkap dengan jumlah item per opsi.
    const filterGroups = computed<FilterGroup[]>(() => {
        const jenisMap = new Map<number, FilterOption>();
        const kategoriMap = new Map<number, FilterOption>();
        const labMap = new Map<number, FilterOption>();

        const bump = (map: Map<number, FilterOption>, id: number, label: string) => {
            const existing = map.get(id);
            if (existing) {
                existing.count = (existing.count ?? 0) + 1;
            } else {
                map.set(id, { id, label, count: 1 });
            }
        };

        for (const item of pengadaan.barang_masuks ?? []) {
            const barang = item.barang;
            if (!barang) continue;
            if (barang.jenis) bump(jenisMap, barang.jenis.id, barang.jenis.nama_jenis);
            if (barang.kategori) bump(kategoriMap, barang.kategori.id, barang.kategori.nama_kategori);
            if (barang.laboratorium) bump(labMap, barang.laboratorium.id, barang.laboratorium.nama_lab);
        }

        const toOptions = (map: Map<number, FilterOption>) =>
            Array.from(map.values()).sort((a, b) => a.label.localeCompare(b.label, "id"));

        return [
            { key: "jenis", title: "Jenis", options: toOptions(jenisMap) },
            { key: "kategori", title: "Kategori", options: toOptions(kategoriMap) },
            { key: "laboratorium", title: "Laboratorium", options: toOptions(labMap) },
        ];
    });

    const filteredItems = computed(() => {
        const keyword = search.value.trim().toLowerCase();

        return (pengadaan.barang_masuks ?? []).filter((item) => {
            const nama = item.barang?.nama_barang ?? "";
            const kode = item.barang?.kode_barang ?? "";

            const matchKeyword = !keyword || nama.toLowerCase().includes(keyword) || kode.toLowerCase().includes(keyword);

            const matchGroup = (key: string, id?: number | null) => {
                const selected = filters.value[key] ?? [];
                return selected.length === 0 || (id != null && selected.includes(id));
            };

            return (
                matchKeyword &&
                matchGroup("jenis", item.barang?.jenis?.id) &&
                matchGroup("kategori", item.barang?.kategori?.id) &&
                matchGroup("laboratorium", item.barang?.laboratorium?.id)
            );
        });
    });

    // Satu chip per pilihan yang dicentang, key berbentuk "jenis:3"
    const activeFilters = computed<FilterChip[]>(() => {
        const chips: FilterChip[] = [];
        for (const group of filterGroups.value) {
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
        filters.value = { jenis: [], kategori: [], laboratorium: [] };
    };

    const { paginatedItems, currentPage, totalPages, perPage, goToPage } = usePagination(filteredItems);

    // STATUS (mode selesai — read-only)

    const isSelesai = pengadaan.status === "selesai";
    const barangMasukCount = pengadaan.barang_masuks?.length ?? 0;

    // RINGKASAN (kartu Informasi Pengadaan, mode selesai)

    const items = pengadaan.barang_masuks ?? [];

    const totalBarang = pengadaan.jumlah_item ?? items.length;
    const volume = pengadaan.jumlah_kuantitas ?? items.reduce((total, item) => total + item.jumlah, 0);

    return {
        search,
        filters,
        filterGroups,
        activeFilters,
        removeFilter,
        clearAllFilters,
        filteredItems,
        paginatedItems,
        currentPage,
        totalPages,
        perPage,
        goToPage,

        // Helper
        formatTanggal,

        // STATUS
        isSelesai,
        barangMasukCount,

        // RINGKASAN
        totalBarang,
        volume,
    };
}
