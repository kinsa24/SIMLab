<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import { Eye, FileText, Printer } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { useLaporanOpnameIndex, type LaporanOpnameReport } from "./composables/useLaporanOpnameIndex";
import { laporanStatusInfo } from "@/utils/stokOpnameStatus";
import { formatTanggalWaktu } from "@/utils/date";
import type { PaginatorMeta } from "@/types/models";

const props = defineProps<{
    reports: LaporanOpnameReport[];
    meta: PaginatorMeta;
    filters: { q: string };
    indexUrl: string;
}>();

const {
    search,
    rows,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
} = useLaporanOpnameIndex(
    toRef(props, "reports"),
    toRef(props, "meta"),
    props.indexUrl,
);
</script>

<template>
    <Head title="Laporan Stok Opname" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Laporan › Stok Opname"
                title="Laporan Stok Opname"
                subtitle="Rekap volume pengadaan dan sisa stok per sumber dan periode."
            />

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    { label: 'Sumber', width: '26%' },
                    { label: 'Periode', width: '24%' },
                    { label: 'Jumlah', align: 'center', width: '110px' },
                    { label: 'Status', align: 'center', width: '130px' },
                    { label: 'Aksi', align: 'center', width: '80px' },
                ]"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                :is-filtered="!!search"
                empty-text="Belum ada pengadaan selesai."
                filtered-empty-text="Tidak ada laporan yang cocok dengan pencarian."
                @update:current-page="goToPage"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari sumber atau periode..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="`${row.sumber}|${row.periode}`">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ row.sumber || "-" }}
                        </td>

                        <td>{{ row.periode }}</td>

                        <td class="!text-center">{{ row.jumlah_barang }}</td>

                        <td class="!whitespace-nowrap !text-center">
                            <span
                                class="inline-flex items-center rounded-lg px-2 py-1 text-xs"
                                :class="laporanStatusInfo(row.status).color"
                                :title="row.finalized_at ? `Terkunci ${formatTanggalWaktu(row.finalized_at)}` : undefined"
                            >
                                {{ laporanStatusInfo(row.status).label }}
                            </span>
                            <span
                                v-if="row.status === 'final' && row.finalized_at"
                                class="mt-1 block text-[11px] text-gray-500 dark:text-gray-400"
                            >
                                {{ formatTanggalWaktu(row.finalized_at) }}
                            </span>
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem
                                    :icon="Eye"
                                    label="Detail"
                                    :href="row.show_url"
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
