import { ref, computed, type ComputedRef } from "vue";
import type { FilterGroup } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";

export interface OpnameItemRow {
    nama_barang: string;
    kode_barang: string;
    nama_jenis: string;
    jenis_id: number | null;
    selisih: number;
}

type FilterKey = keyof OpnameItemRow;

const GROUP_DEFS = [
    { key: "jenis", title: "Jenis", idKey: "jenis_id", labelKey: "nama_jenis" },
] as const satisfies readonly { key: string; title: string; idKey: FilterKey; labelKey: FilterKey }[];

const emptyFilters = (): Record<string, number[]> => ({ jenis: [] });

export function useStokOpnameFilters<T extends OpnameItemRow>(items: ComputedRef<T[]>) {
    const search = ref("");
    const hanyaSelisih = ref(false);
    const filters = ref<Record<string, number[]>>(emptyFilters());

    const filterGroups = computed<FilterGroup[]>(() =>
        GROUP_DEFS.map((group) => {
            const map = new Map<number, string>();

            for (const item of items.value) {
                const id = item[group.idKey] as number | null;
                const label = item[group.labelKey] as string;

                if (id !== null && label) map.set(id, label);
            }

            return {
                key: group.key,
                title: group.title,
                options: Array.from(map, ([id, label]) => ({ id, label })).sort((a, b) =>
                    a.label.localeCompare(b.label),
                ),
            };
        }),
    );

    const activeFilters = computed<FilterChip[]>(() => {
        const chips: FilterChip[] = [];

        for (const group of filterGroups.value) {
            const selected = filters.value[group.key] ?? [];

            for (const option of group.options) {
                if (selected.includes(option.id)) {
                    chips.push({ key: `${group.key}:${option.id}`, label: option.label });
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
            [group]: (filters.value[group] ?? []).filter((value) => value !== id),
        };
    };

    const clearAllFilters = () => {
        filters.value = emptyFilters();
    };

    const filteredItems = computed(() => {
        const keyword = search.value.trim().toLowerCase();

        return items.value.filter((item) => {
            const matchKeyword =
                !keyword ||
                item.nama_barang.toLowerCase().includes(keyword) ||
                item.kode_barang.toLowerCase().includes(keyword);

            const matchFilters = GROUP_DEFS.every((group) => {
                const selected = filters.value[group.key] ?? [];
                const value = item[group.idKey] as number | null;

                return selected.length === 0 || (value !== null && selected.includes(value));
            });

            const matchSelisih = !hanyaSelisih.value || item.selisih !== 0;

            return matchKeyword && matchFilters && matchSelisih;
        });
    });

    return {
        search,
        hanyaSelisih,
        filters,
        filterGroups,
        activeFilters,
        removeFilter,
        clearAllFilters,
        filteredItems,
    };
}
