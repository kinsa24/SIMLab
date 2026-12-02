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
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import { Plus, SquarePen, Trash2 } from "lucide-vue-next";
import ActionDropdown from "@/Components/Dropdown/ActionDropdown.vue";
import ActionDropdownItem from "@/Components/Dropdown/ActionDropdownItem.vue";
import { useLaboratorium, type Laboratorium } from "./composables/useLaboratorium";
import type { PaginatorMeta } from "@/types/models";
import { MAX_FOTO_MB, validasiFoto } from "@/lib/foto";

const props = defineProps<{
    laboratoriums: Laboratorium[];
    laboratoriumMeta: PaginatorMeta;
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
    openCreateModal,
    openEditModal,
    closeModal,
    submit,
    showDeleteDialog,
    itemToDelete,
    openDeleteDialog,
    confirmDelete,
} = useLaboratorium(toRef(props, "laboratoriums"), toRef(props, "laboratoriumMeta"));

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

// Sinkronkan pratinjau dengan foto milik baris yang sedang diedit saat modal
// dibuka, dan bersihkan object URL saat modal ditutup.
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

/** Spasi tidak dihitung terhadap batas 120 karakter. */
const jumlahKarakterDeskripsi = computed(
    () => form.deskripsi.replace(/\s/g, "").length,
);
</script>

<template>
    <Head title="Master Data - Laboratorium" />

    <AdminLayout>
        <div class="font-sans space-y-6">
            <PageHero breadcrumb="Master Data › Laboratorium" title="Data Laboratorium" subtitle="kelola data laboratorium.">
                <template #actions>
                    <HeroButton @click="openCreateModal"><Plus class="size-4" />Add Laboratorium</HeroButton>
                </template>
            </PageHero>

            <DataTable
                :columns="[
                    { label: 'No', align: 'center', width: '56px' },
                    'Laboratorium',
                    { label: 'Aksi', align: 'center', width: '72px' },
                ]"
                min-width="0"
                :total="total"
                :current-page="currentPage"
                :total-pages="totalPages"
                :per-page="perPage"
                :loading="loading"
                @update:current-page="goToPage"
                empty-text="Belum ada data."
                filtered-empty-text="Tidak ada laboratorium yang cocok."
                :is-filtered="!!search"
            >
                <template #filters>
                    <SearchBar v-model="search" placeholder="Cari..." />
                </template>

                <template #body="{ offset }">
                    <tr v-for="(lab, index) in filteredItems" :key="lab.id">
                        <td class="!text-center">{{ offset + index + 1 }}</td>

                        <td class="!text-gray-800 dark:!text-white/90">
                            {{ lab.nama_lab }}
                        </td>

                        <td class="!whitespace-nowrap !text-center">
                            <ActionDropdown>
                                <ActionDropdownItem :icon="SquarePen" label="Edit" @click="openEditModal(lab)" />
                                <ActionDropdownItem :icon="Trash2" label="Hapus" variant="danger" @click="openDeleteDialog(lab)" />
                            </ActionDropdown>
                        </td>
                    </tr>
                </template>
            </DataTable>
        </div>

        <!-- Modal Tambah/Edit -->
        <Modal :open="showModal" @close="closeModal">
            <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
                {{ modalMode === "create" ? "Tambah Laboratorium" : "Edit Laboratorium" }}
            </h2>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <InputLabel for="nama_lab" value="Nama Laboratorium" required />
                    <TextInput
                        id="nama_lab"
                        v-model="form.nama_lab"
                        type="text"
                        class="mt-1.5 block w-full"
                        autofocus
                        placeholder="Contoh: Embedded System"
                    />
                    <InputError :message="form.errors.nama_lab" />
                </div>

                <div>
                    <InputLabel for="deskripsi" value="Deskripsi" />
                    <textarea
                        id="deskripsi"
                        v-model="form.deskripsi"
                        rows="3"
                        class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-900"
                        placeholder="Deskripsi singkat laboratorium (opsional)"
                    />
                    <p
                        class="mt-1 text-xs"
                        :class="jumlahKarakterDeskripsi > 120 ? 'text-red-600 dark:text-red-400' : 'text-gray-500'"
                    >
                        {{ jumlahKarakterDeskripsi }}/120 karakter (spasi tidak dihitung)
                    </p>
                    <InputError :message="form.errors.deskripsi" />
                </div>

                <div>
                    <InputLabel for="foto" value="Foto Laboratorium" />
                    <div class="mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-start">
                        <div
                            class="flex h-24 w-32 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-dashed border-gray-300 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"
                        >
                            <img
                                v-if="pratinjauFoto"
                                :src="pratinjauFoto"
                                alt="Pratinjau foto laboratorium"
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

            <AuditLabel tipe="laboratoriums" :id="editing?.id" />
        </Modal>

        <ConfirmDialog
            v-model:open="showDeleteDialog"
            title="Hapus Laboratorium?"
            :description="`Laboratorium ${itemToDelete?.nama_lab ?? ''} akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-label="Hapus"
            danger
            @confirm="confirmDelete"
        />
    </AdminLayout>
</template>
