<script setup lang="ts">
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { Eye, EyeOff, SquarePen, Trash2 } from "lucide-vue-next";
import type { Faq } from "@/types/models";

defineProps<{
    rows: Faq[];
    total: number;
    currentPage: number;
    totalPages: number;
    perPage: number;
    loading: boolean;
    search: string;
    filterKategori: number | string;
    kategoriOptions: { id: number; label: string }[];
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:filterKategori", value: number | string): void;
    (e: "update:currentPage", value: number): void;
    (e: "edit", faq: Faq): void;
    (e: "toggle", faq: Faq): void;
    (e: "delete", faq: Faq): void;
}>();

const columns = [
    { label: "No", align: "center" as const, width: "56px" },
    { label: "Pertanyaan" },
    { label: "Kategori", width: "20%" },
    { label: "Status", align: "center" as const, width: "120px" },
    { label: "Aksi", align: "center" as const, width: "72px" },
];

const statusBadgeClass = (isAktif: boolean) =>
    isAktif
        ? "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
        : "bg-gray-500/10 text-gray-500 dark:bg-gray-500/15 dark:text-gray-400";
</script>

<template>
    <DataTable
        :columns="columns"
        :total="total"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        :loading="loading"
        min-width="0"
        empty-text="Belum ada FAQ. Klik + FAQ Baru untuk menambahkan."
        filtered-empty-text="Tidak ada FAQ yang cocok."
        :is-filtered="!!search || !!filterKategori"
        @update:current-page="emit('update:currentPage', $event)"
    >
        <template #filters>
            <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                <div class="min-w-0 flex-1 sm:max-w-sm">
                    <SearchBar
                        :model-value="search"
                        stretch
                        placeholder="Cari pertanyaan..."
                        @update:model-value="emit('update:search', $event)"
                    />
                </div>

                <FilterDropdown
                    :model-value="filterKategori"
                    :options="kategoriOptions"
                    placeholder="Semua Kategori"
                    class="shrink-0"
                    @update:model-value="emit('update:filterKategori', $event)"
                />
            </div>
        </template>

        <template #body="{ offset }">
            <tr v-for="(row, index) in rows" :key="row.id">
                <td class="!text-center">
                    {{ offset + index + 1 }}
                </td>
                <td class="!whitespace-normal">
                    <span class="font-medium text-gray-800 dark:text-white/90">
                        {{ row.pertanyaan }}
                    </span>
                </td>
                <td>{{ row.kategori?.nama ?? "-" }}</td>
                <td class="!text-center">
                    <span
                        class="inline-flex items-center justify-center rounded-lg px-2 py-1 text-center text-xs"
                        :class="statusBadgeClass(row.is_aktif)"
                    >
                        {{ row.is_aktif ? "Aktif" : "Nonaktif" }}
                    </span>
                </td>
                <td class="!whitespace-nowrap !text-center">
                    <ActionDropdown>
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', row)" />
                        <ActionDropdownItem
                            :icon="row.is_aktif ? EyeOff : Eye"
                            :label="row.is_aktif ? 'Nonaktifkan' : 'Aktifkan'"
                            @click="emit('toggle', row)"
                        />
                        <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="emit('delete', row)" />
                    </ActionDropdown>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
