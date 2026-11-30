<script setup lang="ts">
import { computed } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, router } from "@inertiajs/vue3";
import { ArrowLeft, FileText } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import { usePagination } from "@/composables/usePagination";
import { laporanStatusInfo, type LaporanOpnameStatus } from "@/utils/stokOpnameStatus";
import { formatTanggalWaktu } from "@/utils/date";

type LaporanOpnameRow = {
    barang_id: number;
    nama_barang: string;
    spesifikasi: string | null;
    volume: number;
    satuan: string;
    sisa: number;
    keterangan: string;
};

const props = defineProps<{
    rows: LaporanOpnameRow[];
    meta: { total: number };
    filters: { sumber: string; periode: string };
    status: LaporanOpnameStatus;
    finalized_at: string | null;
    indexUrl: string;
    pdfUrl: string;
}>();

const rowsRef = computed(() => props.rows);
const { currentPage, totalPages, perPage, paginatedItems, goToPage } = usePagination(rowsRef, 16);

const subtitle = computed(
    () => `${props.filters.sumber || "Semua sumber"} • ${props.filters.periode}`,
);

const statusBadge = computed(() => laporanStatusInfo(props.status));

const statusNote = computed(() => {
    switch (props.status) {
        case "final":
            return `Data final. Sisa terkunci sejak ${formatTanggalWaktu(props.finalized_at)} dan tidak berubah mengikuti pergerakan stok terbaru.`;
        case "berjalan":
            return "Opname masih berjalan. Sisa dihitung dari stok saat ini dan dapat berubah sampai seluruh laboratorium difinalisasi.";
        case "belum_opname":
            return "Periode ini belum diopname. Sisa dihitung dari stok saat ini dan belum dikunci.";
        default:
            return "Menampilkan seluruh sumber. Pilih satu sumber untuk melihat status kunci laporan.";
    }
});
</script>

<template>
    <Head title="Detail Laporan Stok Opname" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Stok Opname › Detail"
                :parent-href="indexUrl"
                title="Laporan Stok Opname"
                :subtitle="subtitle"
            >
                <template #actions>
                    <span
                        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium"
                        :class="statusBadge.color"
                    >
                        {{ statusBadge.label }}
                    </span>

                    <HeroButton :as="'a'" :href="pdfUrl" class="shrink-0">
                        <FileText class="h-4 w-4" />
                        Cetak PDF
                    </HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    { label: 'Nama Bahan', width: '18%' },
                    { label: 'Spesifikasi', width: '30%' },
                    { label: 'Volume', align: 'center', width: '80px' },
                    { label: 'Satuan', align: 'center', width: '90px' },
                    { label: 'Sisa', align: 'center', width: '80px' },
                    { label: 'Keterangan', width: '22%' },
                ]"
                :total="meta.total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                empty-text="Tidak ada barang pada sumber dan periode ini."
                @update:current-page="goToPage"
            >
                <template #body="{ offset }">
                    <tr v-for="(row, index) in paginatedItems" :key="row.barang_id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ row.nama_barang }}
                        </td>

                        <td class="whitespace-pre-line">{{ row.spesifikasi || "-" }}</td>

                        <td class="!text-center">{{ row.volume }}</td>

                        <td class="!text-center">{{ row.satuan }}</td>

                        <td class="!text-center">{{ row.sisa }}</td>

                        <td class="whitespace-pre-line">
                            {{ row.keterangan }}
                        </td>
                    </tr>
                </template>

                <template #footer-note>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ statusNote }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Sisa adalah sisa stok dari pengadaan pada sumber dan periode ini,
                        sehingga tidak melebihi Volume.
                    </p>
                </template>
            </DataTable>

            <div class="flex items-center">
                <SecondaryButton class="shrink-0 px-3 sm:px-4" @click="router.visit(indexUrl)">
                    <ArrowLeft class="size-4" />
                    Kembali
                </SecondaryButton>
            </div>
        </div>
    </AdminLayout>
</template>
