<script setup lang="ts">
import { toRef } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import DataTable from "@/Components/Table/DataTable.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Plus, Pencil, Eye, Trash2 } from "lucide-vue-next";
import { useStokOpnameKegiatan } from "../composables/useStokOpnameKegiatan";
import { opnameStatusInfo } from "@/utils/stokOpnameStatus";
import { tanggalSaja } from "@/utils/date";
import type { StokOpname } from "@/types/models";

const props = defineProps<{
    kegiatan: {
        id: number;
        nama: string;
        sumber: string | null;
        periode: string | null;
        tanggal: string;
    };
    opnames: StokOpname[];
}>();

const {
    rows,
    showDeleteDialog,
    rowToDelete,
    openDeleteDialog,
    confirmDelete,
    formatTanggal,
} = useStokOpnameKegiatan(toRef(props, "opnames"));
</script>

<template>
    <Head :title="props.kegiatan.nama" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero
                :breadcrumb="`Stok Opname › ${props.kegiatan.nama}`"
                :parent-href="stafPath('/admin/stok-opname')"
                :title="props.kegiatan.nama"
                :subtitle="`Pelaksanaan opname per laboratorium, ${formatTanggal(props.kegiatan.tanggal)}.`"
            >
                <template #actions>
                    <HeroButton
                        :as="Link"
                        :href="stafPath(`/admin/stok-opname/create?kegiatan=${props.kegiatan.id}`)"
                        class="shrink-0"
                    >
                        <Plus class="h-4 w-4" />
                        Tambah Laboratorium
                    </HeroButton>
                </template>
            </PageHero>

            <!-- Daftar opname per laboratorium -->
            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    { label: 'Tanggal', width: '28%', class: '!pl-3' },
                    { label: 'Laboratorium', class: '!pl-3' },
                    { label: 'Status', width: '18%', align: 'center' },
                    { label: 'Aksi', align: 'center', width: '88px' },
                ]"
                :total="rows.length"
                :current-page="1"
                :total-pages="1"
                :per-page="rows.length || 10"
                empty-text="Belum ada opname laboratorium di kegiatan ini."
            >
                <template #body>
                    <tr v-for="(row, index) in rows" :key="row.id">
                        <td class="!text-center">{{ index + 1 }}</td>

                        <td class="!whitespace-nowrap !pl-3 !text-gray-800 dark:!text-white/90">
                            {{ formatTanggal(row.tanggal_opname) }}
                        </td>

                        <td class="!pl-3">{{ row.laboratorium?.nama_lab ?? "-" }}</td>

                        <td class="!text-center">
                            <span
                                class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs"
                                :class="opnameStatusInfo(row).color"
                            >
                                {{ opnameStatusInfo(row).label }}
                            </span>
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem
                                    v-if="row.status !== 'selesai'"
                                    :icon="Pencil"
                                    label="Edit"
                                    :href="stafPath(`/admin/stok-opname/${tanggalSaja(row.tanggal_opname)}/${row.id}`)"
                                />
                                <ActionDropdownItem
                                    v-else
                                    :icon="Eye"
                                    label="Detail"
                                    :href="stafPath(`/admin/stok-opname/${tanggalSaja(row.tanggal_opname)}/${row.id}`)"
                                />
                                <ActionDropdownItem
                                    v-if="row.status !== 'selesai'"
                                    :icon="Trash2"
                                    label="Hapus"
                                    variant="danger"
                                    @click="openDeleteDialog(row)"
                                />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Delete Confirmation -->
        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Stok Opname?"
            :description="`Draft stok opname tanggal ${rowToDelete ? formatTanggal(rowToDelete.tanggal_opname) : ''} beserta seluruh item di dalamnya akan dihapus permanen. Stok tidak berubah karena draft belum difinalisasi.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
