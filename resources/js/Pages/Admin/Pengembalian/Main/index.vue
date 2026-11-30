<script setup lang="ts">
import { toRef, ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import PageHero from "@/Components/Hero/PageHero.vue";
import SearchBar from "@/Components/Search/SearchBar.vue";
import { CheckCircle2 } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import StatusBadge from "@/Components/Badge/StatusBadge.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import { isTerlambat, rolePeminjamLabel } from "@/composables/usePeminjaman";
import ProsesPengembalianModal from "./ProsesPengembalianModal.vue";
import { usePengembalianIndex } from "../composables/usePengembalianIndex";
import type { Peminjaman, PaginatorMeta } from "@/types/models";

const props = defineProps<{
    pengembalians: Peminjaman[];
    pengembalianMeta: PaginatorMeta;
}>();

const { search, rows, currentPage, totalPages, total, perPage, goToPage, loading, formatTanggal } = usePengembalianIndex(
    toRef(props, "pengembalians"),
    toRef(props, "pengembalianMeta"),
);

const prosesOpen = ref(false);
const prosesRow = ref<Peminjaman | null>(null);

function bukaProses(row: Peminjaman) {
    prosesRow.value = row;
    prosesOpen.value = true;
}

// Kolom ringkas sesuai isi; kolom Nama & Barang menyerap sisa ruang agar jarak antar kolom tidak melebar
const columns = [
    { label: "No", align: "left" as const, width: "56px", class: "!px-3" },
    { label: "Nama", align: "left" as const, width: "24%", class: "!px-3" },
    { label: "Role", align: "left" as const, width: "110px", class: "!px-3" },
    { label: "Tanggal Pinjam", align: "left" as const, width: "140px", class: "!px-3" },
    { label: "Barang", align: "left" as const, class: "!px-3" },
    { label: "Status", align: "center" as const, width: "150px", class: "!px-3" },
    { label: "Aksi", align: "right" as const, width: "72px", class: "!px-3" },
];
</script>

<template>
    <Head title="Pengembalian" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <!-- Hero -->
            <PageHero breadcrumb="Pengembalian" title="Pengembalian" subtitle="Ajuan pengembalian dari pengguna menunggu konfirmasi." />

            <!-- Table -->
            <DataTable
                :columns="columns"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                empty-text="Belum ada ajuan pengembalian dari user."
                filtered-empty-text="Tidak ada pengembalian yang cocok."
                :is-filtered="!!search"
                @update:current-page="goToPage"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari nama peminjam, NIM/NIP..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!px-3 !text-left">{{ offset + index + 1 }}</td>

                        <td class="!px-3 !text-left !text-gray-800 dark:!text-white/90">
                            <span class="block leading-tight">{{ row.user?.nama_lengkap }}</span>
                            <span class="block text-[11px] leading-none font-normal text-gray-500 dark:text-gray-400">
                                {{ row.user?.identifier }}
                            </span>
                        </td>

                        <td class="!px-3 !text-left !whitespace-nowrap">{{ rolePeminjamLabel(row.user?.role) }}</td>

                        <td class="!px-3 !text-left !whitespace-nowrap">{{ formatTanggal(row.tanggal_pinjam) }}</td>

                        <td class="!px-3 !text-left">
                            <span
                                class="inline-flex items-center whitespace-nowrap rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-bold text-gray-600 dark:bg-gray-800 dark:text-gray-400"
                            >
                                {{ row.jumlah_menunggu_kembali }} pending / {{ row.jumlah_selesai }} completed
                            </span>
                        </td>

                        <td class="!px-3 !text-center !whitespace-nowrap">
                            <StatusBadge status="menunggu_pengembalian" :terlambat="isTerlambat(row)" />
                        </td>

                        <td class="!px-3 !whitespace-nowrap !text-right">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="CheckCircle2" label="Proses Ajuan" @click="bukaProses(row)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>

            <ProsesPengembalianModal :open="prosesOpen" :row="prosesRow" @close="prosesOpen = false" />
        </div>
    </AdminLayout>
</template>
