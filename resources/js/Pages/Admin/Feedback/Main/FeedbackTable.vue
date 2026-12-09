<script setup lang="ts">
import { ref } from "vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import { formatTanggalWaktu } from "@/utils/date";
import type { Feedback } from "@/types/models";
import DetailFeedback from "./DetailFeedback.vue";

const props = defineProps<{
    rows: Feedback[];
    ratingOptions: { value: number; label: string }[];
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
}>();

const columns = [
    { label: "No", align: "center" as const, width: "30px" },
    { label: "Nama", width: "18%" },
    { label: "Jenis Layanan", width: "15%" },
    { label: "Kepuasan", align: "center" as const, width: "130px" },
    { label: "Masukan & Saran" },
    { label: "Tanggal", align: "center" as const, width: "170px" },
    { label: "Aksi", align: "center" as const, width: "80px" },
];

const labelRating = (rating: number) => props.ratingOptions.find((opt) => opt.value === rating)?.label ?? String(rating);

const roleLabel = (role?: string | null) => (role === "dosen" ? "Dosen" : role === "mahasiswa" ? "Mahasiswa" : "-");

/** Rata-rata jawaban; backend mengirim `rata`, fallback hitung dari jawaban. */
const rataItem = (item: Feedback): number | null => {
    if (typeof item.rata === "number") {
        return item.rata;
    }

    const nilai = (item.jawaban ?? []).map((jawaban) => jawaban.nilai);

    if (!nilai.length) {
        return null;
    }

    return nilai.reduce((jumlah, n) => jumlah + n, 0) / nilai.length;
};

const desimal = (nilai: number | null) => (nilai === null ? "-" : nilai.toFixed(1).replace(".", ","));

const badgeClass = (rating: number) => {
    if (rating <= 2) {
        return "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
    }

    if (rating < 4) {
        return "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400";
    }

    return "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400";
};

// Modal detail jawaban
const detailOpen = ref(false);
const detailFeedback = ref<Feedback | null>(null);

function bukaDetail(row: Feedback): void {
    detailFeedback.value = row;
    detailOpen.value = true;
}
</script>

<template>
    <DataTable
        :columns="columns"
        :total="total"
        :current-page="currentPage"
        :total-pages="totalPages"
        :per-page="perPage"
        :loading="loading"
        empty-text="Belum ada feedback. Feedback dari mahasiswa & dosen akan muncul di sini."
        filtered-empty-text="Tidak ada feedback yang cocok."
        :is-filtered="!!search || !!filterKategori"
        @update:current-page="emit('update:currentPage', $event)"
    >
        <template #filters>
            <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                <div class="min-w-0 flex-1 sm:max-w-sm">
                    <SearchBar
                        :model-value="search"
                        stretch
                        placeholder="Cari nama, NIM/NIP, pertanyaan, atau masukan..."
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

        <template #mobile="{ offset }">
            <div v-for="(row, index) in rows" :key="row.id" class="px-4 py-3.5 sm:px-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-sm font-medium text-gray-800 dark:text-white/90">
                            {{ row.user?.nama_lengkap ?? "-" }}
                        </p>
                        <p class="mt-0.5 break-words text-[11px] text-gray-500 dark:text-gray-400">
                            {{ row.user?.identifier ?? "-" }} · {{ roleLabel(row.user?.role) }}
                        </p>
                    </div>

                    <span
                        v-if="rataItem(row) !== null"
                        class="shrink-0 whitespace-nowrap rounded-lg px-2 py-1 text-[11px] font-medium"
                        :class="badgeClass(rataItem(row) as number)"
                    >
                        {{ desimal(rataItem(row)) }}/5 · {{ labelRating(Math.round(rataItem(row) as number)) }}
                    </span>
                    <span v-else class="shrink-0 text-xs text-gray-400 dark:text-gray-500">-</span>
                </div>

                <div class="mt-2 flex flex-col items-start gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                    <span
                        class="max-w-full break-words rounded bg-gray-100 px-1.5 py-0.5 font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                    >
                        {{ row.kategori?.nama ?? "-" }}
                    </span>
                    <span>{{ formatTanggalWaktu(row.created_at) }}</span>
                </div>

                <p
                    v-if="row.masukan"
                    class="mt-2 line-clamp-3 whitespace-pre-line break-words text-xs text-gray-600 dark:text-gray-300"
                >
                    {{ row.masukan }}
                </p>
                <p v-else class="mt-2 text-xs italic text-gray-400 dark:text-gray-500">Tidak ada masukan.</p>

                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="text-[11px] text-gray-400 dark:text-gray-500">#{{ offset + index + 1 }}</span>
                    <button
                        type="button"
                        class="rounded-md border border-border px-2.5 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        @click="bukaDetail(row)"
                    >
                        Detail
                    </button>
                </div>
            </div>
        </template>

        <template #body="{ offset }">
            <tr v-for="(row, index) in rows" :key="row.id">
                <td class="!text-center align-top">
                    {{ offset + index + 1 }}
                </td>
                <td class="align-top">
                    <span class="block font-medium text-gray-800 dark:text-white/90">
                        {{ row.user?.nama_lengkap ?? "-" }}
                    </span>
                    <span class="mt-0.1 block text-[11px] text-gray-500 dark:text-gray-400">
                        {{ row.user?.identifier ?? "-" }} · {{ roleLabel(row.user?.role) }}
                    </span>
                </td>
                <td class="align-top">{{ row.kategori?.nama ?? "-" }}</td>
                <td class="!text-center align-top">
                    <template v-if="rataItem(row) !== null">
                        <span
                            class="inline-flex items-center justify-center rounded-lg px-2 py-1 text-xs"
                            :class="badgeClass(rataItem(row) as number)"
                        >
                            {{ desimal(rataItem(row)) }}/5 · {{ labelRating(Math.round(rataItem(row) as number)) }}
                        </span>
                    </template>
                    <span v-else class="text-xs text-gray-400 dark:text-gray-500">-</span>
                </td>
                <td class="!whitespace-normal align-top">{{ row.masukan || "-" }}</td>
                <td class="!text-center !whitespace-normal align-top">{{ formatTanggalWaktu(row.created_at) }}</td>
                <td class="!text-center align-top">
                    <button
                        type="button"
                        class="rounded-md border border-border px-2.5 py-1 text-xs font-medium text-foreground transition-colors hover:bg-muted"
                        @click="bukaDetail(row)"
                    >
                        Detail
                    </button>
                </td>
            </tr>
        </template>
    </DataTable>

    <DetailFeedback
        :open="detailOpen"
        :feedback="detailFeedback"
        :rating-options="ratingOptions"
        @close="detailOpen = false"
    />
</template>