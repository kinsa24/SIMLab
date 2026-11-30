<script setup lang="ts">
import { computed, ref, watch } from "vue";
import FilterBar from "./FilterBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import NumberStepper from "@/Components/Input/NumberStepper.vue";
import type { UnwrapRef } from "vue";
import type { FilterGroup } from "@/types/models";
import type { FilterChip } from "@/Components/Search/ActiveFilters.vue";
import type { useStokOpnameDetail } from "../composables/useStokOpnameDetail";

const props = defineProps<{
    filteredItems: UnwrapRef<ReturnType<typeof useStokOpnameDetail>["filteredItems"]>;
    editForm: ReturnType<typeof useStokOpnameDetail>["editForm"];
    search: string;
    filters: Record<string, number[]>;
    filterGroups: FilterGroup[];
    activeFilters: FilterChip[];
    hanyaSelisih: boolean;
    isEditable: boolean;
    tanggalOpname: string;
    tanggalError?: string;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:filters", value: Record<string, number[]>): void;
    (e: "update:hanyaSelisih", value: boolean): void;
    (e: "update:tanggalOpname", value: string): void;
    (e: "removeFilter", key: string): void;
    (e: "clearAllFilters"): void;
}>();

// Paginasi klien: 16 baris/halaman — footer hanya muncul saat total > 16
const perPage = 16;
const currentPage = ref(1);
const totalPages = computed(() => Math.max(1, Math.ceil(props.filteredItems.length / perPage)));
const pagedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return props.filteredItems.slice(start, start + perPage);
});

watch([() => props.search, () => props.filters, () => props.hanyaSelisih], () => {
    currentPage.value = 1;
});

watch(totalPages, (last) => {
    if (currentPage.value > last) currentPage.value = last;
});

// Bahan habis pakai tidak punya stok bekas: terpinjam tampil "-".
// Warna selisih selaras badge status
const selisihClass = (selisih: number) => {
    if (selisih < 0) return "!text-red-600 dark:!text-red-400";
    if (selisih > 0) return "!text-blue-600 dark:!text-blue-400";
    return "!text-gray-500 dark:!text-gray-400";
};

// Kolom ringkas sesuai isi; kolom Barang "auto" menyerap sisa ruang agar jarak antar kolom tidak melebar.
// Total kolom tetap: 48 + 96 + 104 + 132 + 72 + 104 + 190 = 746px, Barang minimal ±200px → min-width 58rem
const columns = [
    { label: "No", align: "center" as const, width: "48px", class: "!px-3" },
    { label: "Barang", width: "auto", class: "!px-3" },
    { label: "Terpinjam", width: "96px", class: "!px-3" },
    { label: "Stok Sistem", width: "104px", class: "!px-3" },
    { label: "Stok Fisik", width: "132px", class: "!px-3" },
    { label: "Selisih", width: "72px", class: "!px-3" },
    { label: "Status", width: "104px", class: "!px-3" },
    { label: "Keterangan", width: "190px", class: "!px-3" },
];
</script>

<template>
    <DataTable
        :columns="columns"
        :total="filteredItems.length"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        min-width="58rem"
        empty-text="Tidak ada item yang cocok."
        :is-filtered="!!search || activeFilters.length > 0 || hanyaSelisih"
        @update:current-page="currentPage = $event"
    >
        <template #filters>
            <FilterBar
                :search="search"
                :filters="filters"
                :filter-groups="filterGroups"
                :active-filters="activeFilters"
                :hanya-selisih="hanyaSelisih"
                :is-editable="isEditable"
                :tanggal-opname="tanggalOpname"
                :tanggal-error="tanggalError"
                :showing="filteredItems.length"
                :total="editForm.items.length"
                @update:search="emit('update:search', $event)"
                @update:filters="emit('update:filters', $event)"
                @update:hanya-selisih="emit('update:hanyaSelisih', $event)"
                @update:tanggal-opname="emit('update:tanggalOpname', $event)"
                @remove-filter="emit('removeFilter', $event)"
                @clear-all-filters="emit('clearAllFilters')"
            />
        </template>

        <template #body>
            <tr v-for="(item, idx) in pagedItems" :key="item.id">
                <td class="!px-3 !text-center whitespace-nowrap">
                    {{ (currentPage - 1) * perPage + idx + 1 }}
                </td>

                <td class="!px-3">
                    <span class="block text-gray-800 dark:text-white/90">
                        {{ item.nama_barang }}
                    </span>
                    <span class="mt-0.5 flex flex-wrap items-center gap-1.5">
                        <span
                            class="whitespace-nowrap rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.kode_barang }}
                        </span>
                        <span
                            class="whitespace-nowrap rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {{ item.nama_jenis }}
                        </span>
                    </span>
                </td>

                <td class="!px-3 whitespace-nowrap">
                    <template v-if="!item.is_alat">-</template>
                    <template v-else>
                        {{ item.terpinjam === 0 ? 0 : `${item.terpinjam} ${item.satuan}` }}
                    </template>
                </td>

                <td class="!px-3 whitespace-nowrap">
                    {{ item.stok_sistem === 0 ? 0 : `${item.stok_sistem} ${item.satuan}` }}
                </td>

                <td class="!px-3 whitespace-nowrap">
                    <NumberStepper
                        v-if="isEditable"
                        v-model="editForm.items[item.editIndex].stok_fisik"
                        decrease-label="Kurangi stok fisik"
                        increase-label="Tambah stok fisik"
                    />
                    <span v-else class="text-gray-600 dark:text-gray-400">
                        {{ item.stok_fisik }}
                        {{ item.satuan }}
                    </span>
                </td>

                <td class="!px-3 whitespace-nowrap" :class="selisihClass(item.selisih)">
                    {{ item.selisih > 0 ? `+${item.selisih}` : item.selisih }}
                </td>

                <td class="!px-3 whitespace-nowrap">
                    <span class="inline-flex items-center whitespace-nowrap rounded px-2 py-0.5 text-xs" :class="item.status.color">
                        {{ item.status.label }}
                    </span>
                </td>

                <td class="!px-3">
                    <input
                        v-if="isEditable"
                        v-model="editForm.items[item.editIndex].keterangan"
                        :disabled="item.selisih === 0"
                        type="text"
                        maxlength="120"
                        aria-label="Keterangan opname"
                        class="h-8 w-full rounded-md border-gray-200 px-2 text-[13px] text-gray-700 focus:border-brand-300 focus:ring-brand-500/10 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:disabled:bg-gray-900"
                    />
                    <span v-else class="text-gray-700 dark:text-gray-300">
                        {{ item.keterangan || "-" }}
                    </span>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
