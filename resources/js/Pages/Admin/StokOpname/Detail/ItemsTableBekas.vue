<script setup lang="ts">
import { computed, ref, watch } from "vue";
import DataTable from "@/Components/Table/DataTable.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import NumberStepper from "@/Components/Input/NumberStepper.vue";
import type { UnwrapRef } from "vue";
import type { useStokOpnameDetail } from "../composables/useStokOpnameDetail";

const props = defineProps<{
    filteredItems: UnwrapRef<ReturnType<typeof useStokOpnameDetail>["bekasFilteredItems"]>;
    editForm: ReturnType<typeof useStokOpnameDetail>["editForm"];
    search: string;
    hanyaSelisih: boolean;
    isEditable: boolean;
    total: number;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:hanyaSelisih", value: boolean): void;
}>();

// Paginasi klien: 16 baris/halaman — footer hanya muncul saat total > 16
const perPage = 16;
const currentPage = ref(1);
const totalPages = computed(() => Math.max(1, Math.ceil(props.filteredItems.length / perPage)));
const pagedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return props.filteredItems.slice(start, start + perPage);
});

watch([() => props.search, () => props.hanyaSelisih], () => {
    currentPage.value = 1;
});

watch(totalPages, (last) => {
    if (currentPage.value > last) currentPage.value = last;
});

const selisihClass = (selisih: number) => {
    if (selisih < 0) return "!text-red-600 dark:!text-red-400";
    if (selisih > 0) return "!text-blue-600 dark:!text-blue-400";
    return "!text-gray-500 dark:!text-gray-400";
};

// Kolom bekas tidak memakai filter jenis karena seluruh baris sudah alat.
const columns = [
    { label: "No", align: "center" as const, width: "48px", class: "!px-3" },
    { label: "Barang", width: "auto", class: "!px-3" },
    { label: "Terpinjam", width: "96px", class: "!px-3" },
    { label: "Stok Sisa Pakai", width: "104px", class: "!px-3" },
    { label: "Fisik Sisa Pakai", width: "132px", class: "!px-3" },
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
        empty-text="Laboratorium ini tidak memiliki barang sisa pakai (alat). Barang sisa hanya ada untuk alat yang wajib dikembalikan."
        :is-filtered="!!search || hanyaSelisih"
        @update:current-page="currentPage = $event"
    >
        <template #filters>
            <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
                <SearchBar
                    :model-value="search"
                    stretch
                    placeholder="Cari nama barang..."
                    @update:model-value="emit('update:search', $event)"
                />

                <label
                    class="flex h-11 shrink-0 cursor-pointer items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
                >
                    <input
                        :checked="hanyaSelisih"
                        type="checkbox"
                        class="size-4 shrink-0 rounded border-gray-300 text-brand-500 focus:ring-brand-500/40 dark:border-gray-600 dark:bg-gray-800"
                        @change="emit('update:hanyaSelisih', ($event.target as HTMLInputElement).checked)"
                    />
                    <span class="whitespace-nowrap">Selisih ≠ 0</span>
                </label>
            </div>

            <p class="w-full text-xs text-gray-500 dark:text-gray-400">
                Menampilkan {{ filteredItems.length }} dari {{ total }} alat
            </p>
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
                    {{ item.terpinjam_bekas === 0 ? 0 : `${item.terpinjam_bekas} ${item.satuan}` }}
                </td>

                <td class="!px-3 whitespace-nowrap">
                    {{ item.stok_bekas_sistem === 0 ? 0 : `${item.stok_bekas_sistem} ${item.satuan}` }}
                </td>

                <td class="!px-3 whitespace-nowrap">
                    <NumberStepper
                        v-if="isEditable"
                        v-model="editForm.items[item.editIndex].stok_bekas_fisik"
                        decrease-label="Kurangi fisik sisa pakai"
                        increase-label="Tambah fisik sisa pakai"
                    />
                    <span v-else class="text-gray-600 dark:text-gray-400">
                        {{ item.stok_bekas_fisik }}
                        {{ item.satuan }}
                    </span>
                </td>

                <td
                    class="!px-3 whitespace-nowrap"
                    :class="selisihClass(item.selisih_bekas ?? 0)"
                >
                    <template v-if="item.selisih_bekas === null">-</template>
                    <template v-else>
                        {{ item.selisih_bekas > 0 ? `+${item.selisih_bekas}` : item.selisih_bekas }}
                    </template>
                </td>

                <td class="!px-3 whitespace-nowrap">
                    <span
                        v-if="item.status_bekas"
                        class="inline-flex items-center whitespace-nowrap rounded px-2 py-0.5 text-xs"
                        :class="item.status_bekas.color"
                    >
                        {{ item.status_bekas.label }}
                    </span>
                    <span v-else class="text-gray-400 dark:text-gray-500">-</span>
                </td>

                <td class="!px-3">
                    <input
                        v-if="isEditable"
                        v-model="editForm.items[item.editIndex].keterangan_bekas"
                        :disabled="(item.selisih_bekas ?? 0) === 0"
                        type="text"
                        maxlength="120"
                        aria-label="Keterangan opname barang sisa"
                        class="h-8 w-full rounded-md border-gray-200 px-2 text-[13px] text-gray-700 focus:border-brand-300 focus:ring-brand-500/10 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:disabled:bg-gray-900"
                    />
                    <span v-else class="text-gray-700 dark:text-gray-300">
                        {{ item.keterangan_bekas || "-" }}
                    </span>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
