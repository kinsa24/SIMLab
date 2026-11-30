<script setup lang="ts">
import { computed, toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import { FileText, ImageOff, Printer } from "lucide-vue-next";
import DataTable from "@/Components/Table/DataTable.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import {
    useInventarisReport,
    type InventarisReportFilters,
    type InventarisReportRow,
} from "./composables/useInventarisReport";
import type { PaginatorMeta } from "@/types/models";

const props = defineProps<{
    rows: InventarisReportRow[];
    meta: PaginatorMeta;
    filters: InventarisReportFilters;
    tahunOptions: number[];
    laboratoriumOptions: { value: number; label: string }[];
    kondisiOptions: { value: string; label: string }[];
    indexUrl: string;
    pdfUrl: string;
    printUrl: string;
}>();

const {
    search,
    tahun,
    laboratorium,
    tahunOptions: tahunList,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
} = useInventarisReport(
    toRef(props, "rows"),
    toRef(props, "meta"),
    toRef(props, "filters"),
    toRef(props, "tahunOptions"),
    props.indexUrl,
);

const laboratoriumFilterOptions = computed(() =>
    props.laboratoriumOptions.map((opt) => ({ id: opt.value, label: opt.label })),
);

/** Label kondisi bersumber dari props backend (satu sumber). */
const labelKondisi = (nilai: string) =>
    props.kondisiOptions.find((opt) => opt.value === nilai)?.label ?? nilai;

/** Warna badge kondisi — sama dengan halaman Data Inventaris. */
const kondisiBadge: Record<string, string> = {
    B: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    RR: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    RB: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
};

/** Tempelkan filter aktif ke URL PDF/print agar isinya sama dengan tabel. */
function withFilters(url: string): string {
    const params = new URLSearchParams();
    const q = search.value.trim();
    if (q !== "") params.set("q", q);
    if (tahun.value !== "") params.set("tahun", String(tahun.value));
    if (laboratorium.value !== "") params.set("laboratorium", String(laboratorium.value));

    const query = params.toString();
    return query === "" ? url : `${url}?${query}`;
}

const pdfUrl = computed(() => withFilters(props.pdfUrl));
const printUrl = computed(() => withFilters(props.printUrl));
</script>

<template>
    <Head title="Laporan Inventaris" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Laporan › Inventaris"
                title="Laporan Inventaris"
                subtitle="Daftar aset tetap laboratorium (register), realtime dari data inventaris."
            >
                <template #actions>
                    <HeroButton as="a" :href="printUrl" target="_blank" rel="noopener">
                        <Printer class="size-4" />Print
                    </HeroButton>
                    <HeroButton as="a" :href="pdfUrl">
                        <FileText class="size-4" />Cetak PDF
                    </HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    { label: 'Kode Barang', width: '10%' },
                    { label: 'NUP', width: '7%' },
                    { label: 'Nama Barang', width: '18%' },
                    { label: 'Merk/Tipe', width: '12%' },
                    { label: 'Tahun', align: 'center', width: '6%' },
                    { label: 'Jumlah', align: 'center', width: '6%' },
                    { label: 'Lokasi', width: '12%' },
                    { label: 'Kondisi', align: 'center', width: '9%' },
                    { label: 'Foto', align: 'center', width: '7%' },
                    { label: 'Ket', width: '10%' },
                ]"
                min-width="72rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                :is-filtered="!!search || tahun !== '' || laboratorium !== ''"
                empty-text="Belum ada data alat & bahan."
                filtered-empty-text="Tidak ada alat & bahan yang cocok dengan filter."
                @update:current-page="goToPage"
            >
                <template #filters>
                    <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <SearchBar
                                v-model="search"
                                stretch
                                placeholder="Cari nama, kode, NUP, atau merk..."
                            />
                        </div>

                        <div class="flex shrink-0 items-center gap-3">
                            <div class="w-40">
                                <FilterDropdown
                                    v-model="tahun"
                                    :options="tahunList"
                                    placeholder="Semua Tahun"
                                    no-min-width
                                />
                            </div>

                            <div class="w-48">
                                <FilterDropdown
                                    v-model="laboratorium"
                                    :options="laboratoriumFilterOptions"
                                    placeholder="Semua Laboratorium"
                                    no-min-width
                                />
                            </div>
                        </div>
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td>{{ row.kode_barang ?? "-" }}</td>

                        <td>{{ row.nup ?? "-" }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ row.nama_barang }}
                        </td>

                        <td>{{ row.merk_tipe ?? "-" }}</td>

                        <td class="!text-center">{{ row.tahun_perolehan }}</td>

                        <td class="!text-center tabular-nums">{{ row.jumlah }}</td>

                        <td>{{ row.lokasi }}</td>

                        <td class="!text-center">
                            <span
                                class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs"
                                :class="kondisiBadge[row.kondisi]"
                            >
                                {{ labelKondisi(row.kondisi) }}
                            </span>
                        </td>

                        <td class="!text-center">
                            <div
                                class="mx-auto h-10 w-10 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700"
                            >
                                <img
                                    v-if="row.foto_url"
                                    :src="row.foto_url"
                                    :alt="row.nama_barang"
                                    class="h-full w-full object-cover"
                                >
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-gray-300 dark:text-gray-600"
                                >
                                    <ImageOff class="h-4 w-4" />
                                </div>
                            </div>
                        </td>

                        <td class="!whitespace-normal">
                            {{ row.keterangan || "-" }}
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>
    </AdminLayout>
</template>