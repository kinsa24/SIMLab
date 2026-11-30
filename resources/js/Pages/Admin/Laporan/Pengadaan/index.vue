<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import { Eye, FileText, Printer } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import { formatTanggalWaktu } from "@/utils/date";
import { usePengadaanReport, type PengadaanReportRow } from "./composables/usePengadaanReport";
import type { PaginatorMeta } from "@/types/models";

const props = defineProps<{
    rows: PengadaanReportRow[];
    meta: PaginatorMeta;
    filters: { q: string; tanggal: string; periode: string };
    periods: string[];
    indexUrl: string;
}>();

const {
    search,
    tanggal,
    periode,
    periodeOptions,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
} = usePengadaanReport(
    toRef(props, "rows"),
    toRef(props, "meta"),
    toRef(props, "periods"),
    props.indexUrl,
);
</script>

<template>
    <Head title="Laporan Pengadaan" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Laporan › Pengadaan"
                title="Laporan Pengadaan"
                subtitle="Arsip pengadaan yang telah selesai."
            />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    { label: 'Tanggal', width: '16%' },
                    { label: 'Sumber', width: '18%' },
                    { label: 'Periode', width: '18%' },
                    { label: 'Jumlah Item', align: 'center', width: '12%' },
                    { label: 'Jumlah Unit', align: 'center', width: '12%' },
                    { label: 'Aksi', align: 'center', width: '92px' },
                ]"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                :is-filtered="!!(search || tanggal || periode)"
                empty-text="Belum ada data pengadaan yang selesai."
                filtered-empty-text="Tidak ada data pengadaan yang sesuai dengan filter."
                @update:current-page="goToPage"
            >
                <template #filters>
                    <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                        <SearchBar v-model="search" placeholder="Cari sumber atau periode..." stretch />

                        <input
                            v-model="tanggal"
                            type="date"
                            aria-label="Tanggal"
                            class="h-11 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90 sm:w-44 sm:shrink-0"
                        />

                        <div class="w-full sm:w-52 sm:shrink-0">
                            <FilterDropdown
                                v-model="periode"
                                :options="periodeOptions"
                                placeholder="Semua Periode"
                                no-min-width
                            />
                        </div>
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>
                        <td>{{ formatTanggalWaktu(row.tanggal) || "-" }}</td>
                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ row.sumber || "-" }}
                        </td>
                        <td>{{ row.periode }}</td>
                        <td class="!text-center">{{ row.jumlah_item }}</td>
                        <td class="!text-center">{{ row.jumlah_kuantitas ?? 0 }}</td>
                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem
                                    :icon="Eye"
                                    label="Detail"
                                    :href="row.detail_url"
                                />
                                <ActionDropdownItem
                                    :icon="Printer"
                                    label="Print"
                                    :href="row.print_url"
                                    external
                                />
                                <ActionDropdownItem
                                    :icon="FileText"
                                    label="PDF"
                                    :href="row.pdf_url"
                                    external
                                />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>
    </AdminLayout>
</template>
