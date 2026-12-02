<script setup lang="ts">
import { computed, onBeforeUnmount, ref, toRef, watch } from "vue";
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import SearchBar from "@/Components/Search/SearchBar.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import HeroButton from "@/Components/Button/HeroButton.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import Modal from "@/Components/Modal/Modal.vue";
import DataTable from "@/Components/Table/DataTable.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/Components/Select";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import { Plus, SquarePen, Trash2, ImageOff } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { useInventaris, type Inventaris } from "./composables/useInventaris";
import type { Laboratorium, PaginatorMeta } from "@/types/models";
import { MAX_FOTO_MB, validasiFoto } from "@/lib/foto";

const props = defineProps<{
    inventaris: Inventaris[];
    inventarisMeta: PaginatorMeta;
    laboratoriums: Laboratorium[];
    kondisiOptions: { value: string; label: string }[];
}>();

const {
    search,
    filteredItems,
    currentPage,
    totalPages,
    total,
    perPage,
    goToPage,
    loading,
    showModal,
    modalMode,
    editing,
    form,
    filterLaboratorium,
    filterKondisi,
    openCreateModal,
    openEditModal,
    closeModal,
    submit,
    showDeleteDialog,
    itemToDelete,
    openDeleteDialog,
    confirmDelete,
} = useInventaris(toRef(props, "inventaris"), toRef(props, "inventarisMeta"));

const labOptions = computed(() => props.laboratoriums.map((lab) => ({ id: lab.id, label: lab.nama_lab })));
const filterKondisiOptions = computed(() => props.kondisiOptions.map((opt) => ({ id: opt.value, label: opt.label })));

/** Label kondisi bersumber dari props backend (satu sumber). */
const labelKondisi = (nilai: string) => props.kondisiOptions.find((opt) => opt.value === nilai)?.label ?? nilai;

/** Warna badge kondisi — dipetakan sekali di sini. */
const kondisiBadge: Record<string, string> = {
    B: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    RR: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    RB: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
};

const inputFoto = ref<HTMLInputElement | null>(null);
const pratinjauFoto = ref<string | null>(null);
let urlObjekFoto: string | null = null;

function lepasPratinjauFoto() {
    if (urlObjekFoto) {
        URL.revokeObjectURL(urlObjekFoto);
        urlObjekFoto = null;
    }
}

const pilihFoto = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (!file) {
        lepasPratinjauFoto();
        form.hapus_foto = false;
        form.foto = null;
        form.clearErrors("foto");
        pratinjauFoto.value = editing.value?.url_foto ?? null;
        return;
    }

    const pesan = validasiFoto(file);

    if (pesan) {
        // Jangan kirim file yang pasti ditolak server.
        lepasPratinjauFoto();
        form.foto = null;
        form.hapus_foto = false;
        form.setError("foto", pesan);
        input.value = "";
        pratinjauFoto.value = editing.value?.url_foto ?? null;
        return;
    }

    lepasPratinjauFoto();
    form.hapus_foto = false;
    form.clearErrors("foto");

    form.foto = file;
    urlObjekFoto = URL.createObjectURL(file);
    pratinjauFoto.value = urlObjekFoto;
};

const hapusFoto = () => {
    lepasPratinjauFoto();
    form.foto = null;
    form.hapus_foto = true;
    form.clearErrors("foto");
    pratinjauFoto.value = null;

    if (inputFoto.value) {
        inputFoto.value.value = "";
    }
};

// Sinkronkan pratinjau dengan foto record yang sedang diedit saat modal dibuka.
watch(
    () => showModal.value,
    (open) => {
        lepasPratinjauFoto();

        if (!open) {
            pratinjauFoto.value = null;
            return;
        }

        pratinjauFoto.value = editing.value?.url_foto ?? null;
    },
);

onBeforeUnmount(lepasPratinjauFoto);
</script>

<template>
    <Head title="Data Inventaris" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Master Data › Data Inventaris" title="Data Inventaris" subtitle="register aset tetap laboratorium.">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Tambah Inventaris</HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    { label: 'Kode Barang', align: 'left', width: '10%' },
                    { label: 'NUP', align: 'left', width: '7%' },
                    { label: 'Nama Barang', align: 'left', width: '18%' },
                    { label: 'Merk/Tipe', align: 'left', width: '14%' },
                    { label: 'Tahun', align: 'center', width: '7%' },
                    { label: 'Jumlah', align: 'right', width: '7%' },
                    { label: 'Lokasi', align: 'left', width: '13%' },
                    { label: 'Kondisi', align: 'center', width: '9%' },
                    { label: 'Foto', align: 'center', width: '7%' },
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="76rem"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data inventaris."
                :is-filtered="!!search || !!filterLaboratorium || !!filterKondisi"
                filtered-empty-text="Tidak ada inventaris yang cocok."
            >
                <template #filters>
                    <div class="flex w-full flex-row flex-nowrap items-center gap-3">
                        <div class="min-w-0 flex-1 sm:max-w-sm">
                            <SearchBar v-model="search" stretch placeholder="Cari nama, kode, atau merk..." />
                        </div>

                        <FilterDropdown v-model="filterLaboratorium" :options="labOptions" placeholder="Semua Laboratorium" class="shrink-0" />
                        <FilterDropdown v-model="filterKondisi" :options="filterKondisiOptions" placeholder="Semua Kondisi" class="shrink-0" />
                    </div>
                </template>

                <template #body="{ offset }">
                    <tr v-for="(row, index) in filteredItems" :key="row.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td>{{ row.kode_barang ?? "-" }}</td>

                        <td>{{ row.nup ?? "-" }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">{{ row.nama_barang }}</td>

                        <td>{{ row.merk_tipe ?? "-" }}</td>

                        <td class="!text-center">{{ row.tahun_perolehan }}</td>

                        <td class="!text-right tabular-nums">{{ row.jumlah }}</td>

                        <td>{{ row.laboratorium?.nama_lab ?? "-" }}</td>

                        <td class="!text-center">
                            <span
                                class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs"
                                :class="kondisiBadge[row.kondisi]"
                                >{{ labelKondisi(row.kondisi) }}</span
                            >
                        </td>

                        <td class="!text-center">
                            <div class="mx-auto h-10 w-10 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                                <img
                                    v-if="row.url_foto"
                                    :src="row.url_foto"
                                    :alt="row.nama_barang"
                                    class="h-full w-full object-cover"
                                >
                                <div v-else class="flex h-full w-full items-center justify-center text-gray-300 dark:text-gray-600">
                                    <ImageOff class="h-4 w-4" />
                                </div>
                            </div>
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="SquarePen" label="Edit" @click="openEditModal(row)" />
                                <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="openDeleteDialog(row)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Modal Tambah/Edit -->
        <Modal :open="showModal" max-width="max-w-2xl" @close="closeModal">
            <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
                {{ modalMode === "create" ? "Tambah Inventaris" : "Edit Inventaris" }}
            </h2>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="kode_barang" value="Kode Barang" />
                        <TextInput
                            id="kode_barang"
                            v-model="form.kode_barang"
                            type="text"
                            class="mt-1.5 block w-full"
                            placeholder="Contoh: 02.03.01.01.001"
                        />
                        <InputError :message="form.errors.kode_barang" />
                    </div>

                    <div>
                        <InputLabel for="nup" value="NUP" />
                        <TextInput
                            id="nup"
                            v-model="form.nup"
                            type="text"
                            class="mt-1.5 block w-full"
                            placeholder="Contoh: 12345678"
                        />
                        <InputError :message="form.errors.nup" />
                    </div>
                </div>

                <div>
                    <InputLabel for="nama_barang" value="Nama Barang" required />
                    <TextInput
                        id="nama_barang"
                        v-model="form.nama_barang"
                        type="text"
                        class="mt-1.5 block w-full"
                        autofocus
                        placeholder="Contoh: Komputer Desktop"
                    />
                    <InputError :message="form.errors.nama_barang" />
                </div>

                <div>
                    <InputLabel for="merk_tipe" value="Merk/Tipe" />
                    <TextInput
                        id="merk_tipe"
                        v-model="form.merk_tipe"
                        type="text"
                        class="mt-1.5 block w-full"
                        placeholder="Contoh: Lenovo ThinkCentre M70q"
                    />
                    <InputError :message="form.errors.merk_tipe" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="tahun_perolehan" value="Tahun Perolehan" required />
                        <TextInput
                            id="tahun_perolehan"
                            v-model="form.tahun_perolehan"
                            type="number"
                            class="mt-1.5 block w-full"
                            placeholder="Contoh: 2023"
                        />
                        <InputError :message="form.errors.tahun_perolehan" />
                    </div>

                    <div>
                        <InputLabel for="jumlah" value="Jumlah" required />
                        <TextInput
                            id="jumlah"
                            v-model="form.jumlah"
                            type="number"
                            min="1"
                            class="mt-1.5 block w-full"
                            placeholder="Contoh: 1"
                        />
                        <InputError :message="form.errors.jumlah" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel for="laboratorium_id" value="Lokasi" required />
                        <Select v-model="form.laboratorium_id">
                            <SelectTrigger id="laboratorium_id" class="mt-1.5">
                                <SelectValue placeholder="Pilih laboratorium" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem class="text-xs" v-for="opt in laboratoriums" :key="opt.id" :value="opt.id">
                                    {{ opt.nama_lab }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.laboratorium_id" />
                    </div>

                    <div>
                        <InputLabel for="kondisi" value="Kondisi" required />
                        <Select v-model="form.kondisi">
                            <SelectTrigger id="kondisi" class="mt-1.5">
                                <SelectValue placeholder="Pilih kondisi" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem class="text-xs" v-for="opt in kondisiOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.kondisi" />
                    </div>
                </div>

                <div>
                    <InputLabel for="keterangan" value="Keterangan" />
                    <textarea
                        id="keterangan"
                        v-model="form.keterangan"
                        rows="3"
                        placeholder="Catatan tambahan (opsional)"
                        class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-indigo-300 focus:outline-none focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                    />
                    <InputError :message="form.errors.keterangan" />
                </div>

                <div>
                    <InputLabel for="foto" value="Foto" />
                    <div class="mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-start">
                        <div
                            class="flex h-24 w-32 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-dashed border-gray-300 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"
                        >
                            <img
                                v-if="pratinjauFoto"
                                :src="pratinjauFoto"
                                alt="Pratinjau foto inventaris"
                                class="h-full w-full object-contain"
                            >
                            <span v-else class="px-2 text-center text-[11px] text-gray-500">Belum ada foto</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <input
                                id="foto"
                                ref="inputFoto"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                                @change="pilihFoto"
                            >
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">JPG, PNG, atau WEBP; maksimal {{ MAX_FOTO_MB }} MB.</p>

                            <button
                                v-if="pratinjauFoto"
                                type="button"
                                class="mt-1.5 rounded-md border border-red-200 px-2 py-1 text-[11px] text-red-600 transition-colors hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950"
                                @click="hapusFoto"
                            >
                                Hapus foto
                            </button>
                            <InputError :message="form.errors.foto" />
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton
                        class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                        @click="closeModal"
                        >Batal</SecondaryButton
                    >
                    <PrimaryButton
                        :disabled="form.processing"
                        :show-icon="true"
                        class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan" }}
                    </PrimaryButton>
                </div>
            </form>

            <AuditLabel tipe="inventaris" :id="editing?.id" />
        </Modal>

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Inventaris?"
            :description="`Inventaris ${itemToDelete?.nama_barang ?? ''} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
