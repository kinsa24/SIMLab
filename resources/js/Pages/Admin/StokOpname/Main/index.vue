<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { Plus, Eye } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import { useStokOpnameIndex } from "../composables/useStokOpnameIndex";
import { kegiatanStatusInfo } from "@/utils/stokOpnameStatus";
import type { StokOpnameKegiatan, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    kegiatans: StokOpnameKegiatan[];
    kegiatanMeta: PaginatorMeta;
}>();

const { search, rows, currentPage, totalPages, total, perPage, goToPage, loading, formatTanggal } = useStokOpnameIndex(
    toRef(props, "kegiatans"),
    toRef(props, "kegiatanMeta"),
);

// Lebar kolom proporsional agar jarak antar kolom tidak terlalu jauh saat data sedikit
const columns = [
    { label: "No", align: "center" as const, width: "56px", class: "!px-3" },
    { label: "Sumber Pengadaan", width: "34%", class: "!px-3" },
    { label: "Jumlah Laboratorium", align: "center" as const, width: "15%", class: "!px-3" },
    { label: "Tanggal", width: "24%", class: "!px-3" },
    { label: "Status", align: "center" as const, width: "15%", class: "!px-3" },
    { label: "Aksi", align: "center" as const, width: "88px", class: "!px-3" },
];
</script>

<template>
    <Head title="Stok Opname" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Stok Opname" title="Stok Opname" subtitle="Pemeriksaan dan pencatatan kondisi stok fisik laboratorium.">
                <template #actions>
                    <HeroButton :as="Link" :href="stafPath('/admin/stok-opname/create')" class="shrink-0">
                        <Plus class="h-4 w-4" />
                        Create Opname
                    </HeroButton>
                </template>
            </PageHero>

            <!-- Content -->
            <DataTable
                :columns="columns"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                empty-text="Belum ada kegiatan stok opname."
                filtered-empty-text="Tidak ada kegiatan stok opname yang cocok."
                :is-filtered="!!search"
                @update:current-page="goToPage"
            >
                <!-- Filter -->
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari sumber pengadaan..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!px-3 !text-center">{{ offset + index + 1 }}</td>

                        <td class="!whitespace-normal !px-3">
                            <span class="font-medium text-gray-800 dark:text-white/90">
                                {{ row.nama }}
                            </span>
                        </td>

                        <td class="!px-3 !text-center">
                            <span
                                v-if="row.total_lab"
                                class="font-medium text-gray-800 dark:text-white/90"
                            >
                                {{ row.jumlah_selesai }}/{{ row.total_lab }}
                            </span>
                            <span v-else class="text-gray-400 dark:text-gray-500">-</span>
                        </td>

                        <td class="!whitespace-nowrap !px-3 !text-gray-800 dark:!text-white/90">
                            {{ formatTanggal(row.tanggal) }}
                        </td>

                        <td class="!whitespace-nowrap !px-3 !text-center">
                            <span
                                class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs"
                                :class="kegiatanStatusInfo(row).color"
                            >
                                {{ kegiatanStatusInfo(row).label }}
                            </span>
                        </td>

                        <td class="!whitespace-nowrap !px-3 !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="Eye" label="Detail" :href="stafPath(`/admin/stok-opname/kegiatan/${row.id}`)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>
    </AdminLayout>
</template>
