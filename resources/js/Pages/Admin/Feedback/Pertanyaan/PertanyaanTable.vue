<script setup lang="ts">
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { SquarePen, Trash2 } from "lucide-vue-next";
import type { FeedbackPertanyaan } from "@/types/models";

const props = defineProps<{
    rows: FeedbackPertanyaan[];
    search: string;
}>();

const emit = defineEmits<{
    (e: "update:search", value: string): void;
    (e: "edit", pertanyaan: FeedbackPertanyaan): void;
    (e: "delete", pertanyaan: FeedbackPertanyaan): void;
}>();

const columns = [
    { label: "No", align: "center" as const, width: "56px" },
    { label: "Pertanyaan" },
    { label: "Jumlah Jawaban", align: "center" as const, width: "140px" },
    { label: "Aksi", align: "center" as const, width: "72px" },
];
</script>

<template>
    <DataTable
        :columns="columns"
        :total="rows.length"
        :current-page="1"
        :total-pages="1"
        :per-page="Math.max(rows.length, 1)"
        min-width="40rem"
        empty-text="Belum ada pertanyaan. Klik + Tambah Pertanyaan untuk menambahkan."
        filtered-empty-text="Tidak ada pertanyaan yang cocok."
        :is-filtered="!!search"
    >
        <template #filters>
            <SearchBar :model-value="search" placeholder="Cari pertanyaan..." @update:model-value="emit('update:search', $event)" />
        </template>

        <template #body="{ offset }">
            <tr v-for="(row, index) in rows" :key="row.id">
                <td class="!text-center align-top">
                    {{ offset + index + 1 }}
                </td>
                <td class="!whitespace-normal align-top !text-gray-800 dark:!text-white/90">
                    {{ row.pertanyaan }}
                </td>
                <td class="!text-center align-top">
                    {{ row.jawaban_count ?? 0 }}
                </td>
                <td class="!whitespace-nowrap !text-center align-top">
                    <ActionDropdown>
                        <ActionDropdownItem :icon="SquarePen" label="Edit" @click="emit('edit', row)" />
                        <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="emit('delete', row)" />
                    </ActionDropdown>
                </td>
            </tr>
        </template>
    </DataTable>
</template>