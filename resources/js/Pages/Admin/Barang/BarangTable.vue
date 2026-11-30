<script setup lang="ts">
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterPanel from "@/Components/Search/FilterPanel.vue";
import ActiveFilters from "@/Components/Search/ActiveFilters.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import BarangImage from "@/Components/Image/BarangImage.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { QrCode, SquarePen, Trash2 } from "lucide-vue-next";
import type { FilterGroup } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";
import { stokBaru, stokBekas, punyaStokBekas, type Barang } from "./composables/useBarang";

defineProps<{
    rows: Barang[];
    total: number;
    currentPage: number;
    totalPages: number;
    perPage: number;
    loading: boolean;
    search: string;
    filters: Record<string, number[]>;
    filterGroups: FilterGroup[];
    activeFilters: FilterChip[];
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:filters", value: Record<string, number[]>): void;
    (e: "update:currentPage", value: number): void;
    (e: "removeFilter", key: string): void;
    (e: "clearAllFilters"): void;
    (e: "edit", barang: Barang): void;
    (e: "delete", barang: Barang): void;
    (e: "label", barang: Barang): void;
}>();

// Badge jenis: Alat hijau, Bahan biru
const jenisClass = (nama?: string) => {
    const n = (nama ?? "").toLowerCase();
    if (n.includes("alat")) {
        return "bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400";
    }
    if (n.includes("bahan")) {
        return "bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400";
    }
    return "bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400";
};

// Pill stok baru: 0 merah, 1–5 kuning, di atas 5 hijau.
const stokClass = (stok: number) => {
    if (stok === 0) {
        return "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
    }
    if (stok <= 5) {
        return "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400";
    }
    return "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400";
};

// Pill stok bekas: netral, karena "bekas 0" pada alat itu wajar.
const stokBekasClass = "bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300";
</script>

<template>
    <DataTable
        :columns="[
            { label: 'No', align: 'center', width: '56px' },
            { label: 'Barang', width: '26%' },
            { label: 'Kategori', width: '18%' },
            { label: 'Laboratorium', width: '18%', class: '!pl-10' },
            { label: 'Stok Baru', align: 'center', width: '104px' },
            { label: 'Stok Bekas', align: 'center', width: '104px' },
            { label: 'Gambar', align: 'center', width: '120px' },
            { label: 'Aksi', align: 'center', width: '72px' },
        ]"
        min-width="64rem"
        :total="total"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        :loading="loading"
        empty-text="Belum ada data barang."
        filtered-empty-text="Tidak ada barang yang cocok."
        :is-filtered="!!search || activeFilters.length > 0"
        @update:current-page="emit('update:currentPage', $event)"
    >
        <template #filters>
            <SearchBar :model-value="search" stretch placeholder="Cari..." @update:model-value="emit('update:search', $event)" />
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
            <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ rows.length }} dari {{ total }} barang</p>
        </template>

        <template #mobile>
            <div v-for="item in rows" :key="item.id" class="flex items-start gap-3 px-4 py-3.5 sm:px-6">
                <div class="w-16 shrink-0 overflow-hidden rounded-md">
                    <BarangImage
                        :src="item.url_gambar"
                        :alt="`Gambar ${item.nama_barang}`"
                        icon-class="h-4 w-4"
                        :blur="false"
                    />
                </div>

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ item.nama_barang }}</p>

                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.kode_barang }}
                        </span>
                        <span class="rounded px-2 py-0.5 text-[11px] font-medium" :class="jenisClass(item.jenis?.nama_jenis)">
                            {{ item.jenis?.nama_jenis }}
                        </span>
                    </div>

                    <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">
                        {{ item.laboratorium?.nama_lab }}
                        <template v-if="item.kategori?.nama_kategori"> · {{ item.kategori?.nama_kategori }}</template>
                    </p>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <span class="rounded px-2.5 py-0.5 text-[11px] font-medium" :class="stokClass(stokBaru(item))">
                        Baru {{ stokBaru(item) }}
                        <span v-if="item.satuan" class="ml-1">{{ item.satuan.nama_satuan }}</span>
                    </span>

                    <span
                        v-if="punyaStokBekas(item)"
                        class="rounded px-2.5 py-0.5 text-[11px] font-medium"
                        :class="stokBekasClass"
                    >
                        Bekas {{ stokBekas(item) }}
                        <span v-if="item.satuan" class="ml-1">{{ item.satuan.nama_satuan }}</span>
                    </span>

                    <ActionDropdown>
                        <ActionDropdownItem :icon="QrCode" label="Cetak Barcode" @click="emit('label', item)" />
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', item)" />
                        <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="emit('delete', item)" />
                    </ActionDropdown>
                </div>
            </div>
        </template>

        <template #body="{ offset }">
            <tr v-for="(item, index) in rows" :key="item.id">
                <td class="!text-center">
                    {{ offset + index + 1 }}
                </td>
                <td>
                    <span class="block text-gray-800 dark:text-white/90">
                        {{ item.nama_barang }}
                    </span>
                    <span class="mt-0.5 flex flex-wrap items-center gap-1.5">
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.kode_barang }}
                        </span>
                        <span
                            class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.jenis?.nama_jenis }}
                        </span>
                    </span>
                </td>
                <td>{{ item.kategori?.nama_kategori }}</td>
                <td class="!pl-10">{{ item.laboratorium?.nama_lab }}</td>
                <td class="!pr-2 !text-center">
                    <span class="inline-block rounded px-2.5 py-0.5 text-xs font-medium" :class="stokClass(stokBaru(item))">
                        {{ stokBaru(item) }}
                        <span v-if="item.satuan" class="ml-1">{{ item.satuan.nama_satuan }}</span>
                    </span>
                </td>
                <td class="!pr-2 !text-center">
                    <span
                        v-if="punyaStokBekas(item)"
                        class="inline-block rounded px-2.5 py-0.5 text-xs font-medium"
                        :class="stokBekasClass"
                    >
                        {{ stokBekas(item) }}
                        <span v-if="item.satuan" class="ml-1">{{ item.satuan.nama_satuan }}</span>
                    </span>
                </td>
                <td class="!text-center">
                    <div class="mx-auto w-20 overflow-hidden rounded-md">
                        <BarangImage
                            :src="item.url_gambar"
                            :alt="`Gambar ${item.nama_barang}`"
                            icon-class="h-4 w-4"
                            :blur="false"
                        />
                    </div>
                </td>
                <td class="!whitespace-nowrap !text-center">
                    <ActionDropdown>
                        <ActionDropdownItem :icon="QrCode" label="Cetak Barcode" @click="emit('label', item)" />
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', item)" />
                        <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="emit('delete', item)" />
                    </ActionDropdown>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
