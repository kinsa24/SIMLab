<script setup lang="ts">
import { computed } from "vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterPanel from "@/Components/Search/FilterPanel.vue";
import ActiveFilters from "@/Components/Search/ActiveFilters.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { SquarePen, Trash2 } from "lucide-vue-next";
import type { BarangMasuk, FilterGroup } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";

const props = defineProps<{
    rows: BarangMasuk[];
    total: number;
    currentPage: number;
    totalPages: number;
    perPage: number;
    search: string;
    filters: Record<string, number[]>;
    filterGroups: FilterGroup[];
    activeFilters: FilterChip[];
    barangMasukCount: number;
    /** false = pengadaan selesai: kolom aksi Edit/Hapus disembunyikan */
    editable?: boolean;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:filters", value: Record<string, number[]>): void;
    (e: "update:currentPage", value: number): void;
    (e: "removeFilter", key: string): void;
    (e: "clearAllFilters"): void;
    (e: "edit", item: BarangMasuk): void;
    (e: "delete", item: BarangMasuk): void;
}>();

const editable = computed(() => props.editable !== false);

const columns = computed(() => {
    const base: (string | { label: string; align?: "center" | "right"; width?: string; class?: string })[] = [
        { label: "No", align: "center", width: "56px" },
        { label: "Barang", width: "28%", class: "!pl-2" },
        { label: "Kategori", width: "21%" },
        { label: "Laboratorium", width: "18%" },
        { label: "Volume", align: "center", class: "!pr-12" },
        { label: "Keterangan", width: "16%" },
    ];

    if (editable.value) {
        base.push({ label: "Aksi", align: "center", width: "72px" });
    }

    return base;
});

// Pill volume: 0 merah, 1–5 kuning, di atas 5 hijau
const volumeClass = (stok: number) => {
    if (stok === 0) {
        return "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
    }
    if (stok <= 5) {
        return "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400";
    }
    return "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400";
};
</script>

<template>
    <DataTable
        :columns="columns"
        :total="total"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        empty-text="Belum ada data barang."
        filtered-empty-text="Tidak ada barang yang cocok."
        :is-filtered="!!search || activeFilters.length > 0"
        @update:current-page="emit('update:currentPage', $event)"
    >
        <template #filters>
            <SearchBar stretch :model-value="search" placeholder="Cari..." @update:model-value="emit('update:search', $event)" />
            <FilterPanel
                class="ml-auto"
                :model-value="filters"
                :groups="filterGroups"
                @update:model-value="emit('update:filters', $event)"
            />
        </template>

        <template #after-filters>
            <ActiveFilters
                v-if="activeFilters.length"
                :filters="activeFilters"
                @remove="emit('removeFilter', $event)"
                @clear-all="emit('clearAllFilters')"
            />
            <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ rows.length }} dari {{ barangMasukCount }} barang</p>
        </template>

        <template #mobile>
            <div v-for="item in rows" :key="item.id" class="flex items-start gap-3 px-4 py-3.5 sm:px-6">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ item.barang?.nama_barang }}</p>

                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.barang?.kode_barang }}
                        </span>
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.barang?.jenis?.nama_jenis }}
                        </span>
                    </div>

                    <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">
                        {{ item.barang?.laboratorium?.nama_lab }}
                        <template v-if="item.barang?.kategori?.nama_kategori"> · {{ item.barang.kategori.nama_kategori }}</template>
                    </p>
                    <p v-if="item.keterangan" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ item.keterangan }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <span class="rounded px-2.5 py-0.5 text-[11px]" :class="volumeClass(item.jumlah)">
                        {{ item.jumlah }}
                        <span v-if="item.barang?.satuan" class="ml-1">{{ item.barang.satuan.nama_satuan }}</span>
                    </span>

                    <ActionDropdown v-if="editable">
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', item)" />
                        <ActionDropdownItem
                            :icon="Trash2"
                            label="Hapus"
                            variant="danger"
                            :disabled="barangMasukCount <= 1"
                            @click="emit('delete', item)"
                        />
                    </ActionDropdown>
                </div>
            </div>
        </template>

        <template #body="{ offset }">
            <tr v-for="(item, index) in rows" :key="item.id">
                <td class="!text-center">
                    {{ offset + index + 1 }}
                </td>
                <td class="!pl-2">
                    <span class="block text-gray-800 dark:text-white/90">
                        {{ item.barang?.nama_barang }}
                    </span>
                    <span class="mt-0.5 flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.barang?.kode_barang }}
                        </span>
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.barang?.jenis?.nama_jenis }}
                        </span>
                    </span>
                </td>
                <td>{{ item.barang?.kategori?.nama_kategori }}</td>
                <td>{{ item.barang?.laboratorium?.nama_lab }}</td>
                <td class="!pr-12 !text-center">
                    <span class="inline-block rounded px-2.5 py-0.5 text-xs" :class="volumeClass(item.jumlah)">
                        {{ item.jumlah }}
                        <span v-if="item.barang?.satuan" class="ml-1">{{ item.barang.satuan.nama_satuan }}</span>
                    </span>
                </td>
                <td>{{ item.keterangan || "-" }}</td>
                <td v-if="editable" class="!whitespace-nowrap !text-center">
                    <ActionDropdown>
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', item)" />
                        <ActionDropdownItem
                            :icon="Trash2"
                            label="Hapus"
                            variant="danger"
                            :disabled="barangMasukCount <= 1"
                            @click="emit('delete', item)"
                        />
                    </ActionDropdown>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
