<script setup lang="ts">
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { SquarePen, Trash2 } from "lucide-vue-next";
import type { FeedbackKategori } from "@/types/models";

defineProps<{
    rows: FeedbackKategori[];
    total: number;
    currentPage: number;
    totalPages: number;
    perPage: number;
    loading: boolean;
    search: string;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "update:currentPage", value: number): void;
    (e: "edit", kategori: FeedbackKategori): void;
    (e: "delete", kategori: FeedbackKategori): void;
}>();

const columns = [
    { label: "No", align: "center" as const, width: "56px" },
    { label: "Kategori" },
    { label: "Pesan Panduan", width: "32%" },
    { label: "Jumlah Feedback", align: "center" as const, width: "140px" },
    { label: "Aksi", align: "center" as const, width: "72px" },
];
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
        empty-text="Belum ada kategori. Klik + Tambah Kategori untuk menambahkan."
        filtered-empty-text="Tidak ada kategori yang cocok."
        :is-filtered="!!search"
        @update:current-page="emit('update:currentPage', $event)"
    >
        <template #filters>
            <SearchBar :model-value="search" placeholder="Cari kategori..." @update:model-value="emit('update:search', $event)" />
        </template>

        <template #body="{ offset }">
            <tr v-for="(row, index) in rows" :key="row.id">
                <td class="!text-center">
                    {{ offset + index + 1 }}
                </td>
                <td class="!text-gray-800 dark:!text-white/90">
                    {{ row.nama }}
                </td>
                <td class="!whitespace-normal">
                    <span v-if="row.pesan" class="text-gray-600 dark:text-gray-300">{{ row.pesan }}</span>
                    <span v-else class="text-xs text-gray-400 dark:text-gray-500">Tanpa pesan</span>
                </td>
                <td class="!text-center">
                    {{ row.feedbacks_count ?? 0 }}
                </td>
                <td class="!whitespace-nowrap !text-center">
                    <ActionDropdown>
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', row)" />
                        <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="emit('delete', row)" />
                    </ActionDropdown>
                </td>
            </tr>
        </template>
    </DataTable>
</template>
