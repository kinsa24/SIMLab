<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { InertiaForm } from "@inertiajs/vue3";
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import type { BeritaForm } from "./composables/useBerita";
import { validasiFoto } from "@/lib/foto";

type Option = { id: string; label: string };

const props = defineProps<{
    open: boolean;
    mode: "create" | "edit";
    /** Id berita yang sedang diedit; kosong saat mode tambah. */
    id?: number | null;
    form: InertiaForm<BeritaForm>;
    currentSampulUrl: string | null;
    statusOptions: Option[];
    kategoriOptions: Option[];
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();

const inputSampul = ref<HTMLInputElement | null>(null);
const pratinjauSampul = ref<string | null>(null);
const urlPratinjauSampul = computed(() => pratinjauSampul.value ?? props.currentSampulUrl);
let objectUrlSampul: string | null = null;

function lepasPratinjauSampul() {
    if (objectUrlSampul) {
        URL.revokeObjectURL(objectUrlSampul);
        objectUrlSampul = null;
    }

    pratinjauSampul.value = null;
}

function pilihFile(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    lepasPratinjauSampul();

    if (!file) {
        props.form.gambar_sampul = null;
        props.form.clearErrors("gambar_sampul");
        return;
    }

    const pesan = validasiFoto(file);

    if (pesan) {
        // Jangan kirim file yang pasti ditolak server.
        props.form.gambar_sampul = null;
        props.form.setError("gambar_sampul", pesan);
        input.value = "";
        return;
    }

    props.form.clearErrors("gambar_sampul");
    props.form.gambar_sampul = file;
    objectUrlSampul = URL.createObjectURL(file);
    pratinjauSampul.value = objectUrlSampul;
}

watch(
    () => props.open,
    (open) => {
        if (!open) {
            lepasPratinjauSampul();
            if (inputSampul.value) inputSampul.value.value = "";
        }
    },
);

onBeforeUnmount(lepasPratinjauSampul);
</script>

<template>
    <Modal :open="open" max-width="max-w-3xl" @close="emit('close')">
        <h2 class="mb-4 text-base font-semibold text-gray-900 sm:text-lg dark:text-gray-100">
            {{ mode === "create" ? "Tambah Berita" : "Edit Berita" }}
        </h2>

        <form class="space-y-4 [&_label]:!text-[13px] [&_input]:!text-xs" @submit.prevent="emit('submit')">
            <div>
                <InputLabel for="judul" value="Judul" required />
                <TextInput id="judul" v-model="form.judul" type="text" class="mt-1.5 block w-full" autofocus placeholder="Judul berita" />
                <InputError :message="form.errors.judul" />
            </div>

            <div class="grid gap-4 sm:grid-cols-[repeat(3,minmax(0,1fr))]">
                <div class="min-w-0">
                    <InputLabel for="kategori" value="Kategori" required />
                    <FilterDropdown
                        v-model="form.kategori"
                        :options="kategoriOptions"
                        placeholder="Pilih Kategori"
                        small-text
                        class="mt-1.5 w-full"
                    />
                    <InputError :message="form.errors.kategori" />
                </div>

                <div class="min-w-0">
                    <InputLabel for="status" value="Status" required />
                    <FilterDropdown
                        v-model="form.status"
                        :options="statusOptions"
                        placeholder="Pilih Status"
                        small-text
                        class="mt-1.5 w-full"
                    />
                    <InputError :message="form.errors.status" />
                </div>

                <div class="min-w-0">
                    <InputLabel for="tanggal_terbit" value="Tanggal Terbit" />
                    <TextInput
                        id="tanggal_terbit"
                        v-model="form.tanggal_terbit"
                        type="datetime-local"
                        class="mt-1.5 block w-full min-w-0 !h-11"
                    />
                    <p class="mt-1 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                        <span class="leading-none">*</span>
                        <span>Kosongkan bila terbit sekarang.</span>
                    </p>
                    <InputError :message="form.errors.tanggal_terbit" />
                </div>
            </div>

            <div>
                <InputLabel for="ringkasan" value="Ringkasan" />
                <textarea
                    id="ringkasan"
                    v-model="form.ringkasan"
                    rows="2"
                    maxlength="500"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900"
                    placeholder="Ringkasan singkat untuk kartu berita (opsional)"
                />
                <InputError :message="form.errors.ringkasan" />
            </div>

            <div>
                <InputLabel for="isi" value="Isi Berita" required />
                <textarea
                    id="isi"
                    v-model="form.isi"
                    rows="6"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900"
                    placeholder="Tulis isi berita di sini..."
                />
                <InputError :message="form.errors.isi" />
            </div>

            <div>
                <InputLabel for="gambar_sampul" value="Gambar Sampul" />
                <div class="mt-1.5 flex items-center gap-4">
                    <div
                        class="flex h-24 w-32 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"
                    >
                        <img
                            v-if="urlPratinjauSampul"
                            :src="urlPratinjauSampul"
                            alt="Pratinjau gambar sampul berita"
                            class="h-full w-full object-contain"
                        />
                        <span v-else class="text-xs text-gray-500">Belum ada gambar</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <input
                            ref="inputSampul"
                            id="gambar_sampul"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                            @change="pilihFile"
                        />
                        <p class="mt-2 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span> JPG, PNG, atau WEBP; maksimal 5 MB. </span>
                        </p>
                        <p v-if="urlPratinjauSampul" class="mt-1 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span> Gambar saat ini tetap digunakan. Pilih file baru jika ingin menggantinya. </span>
                        </p>
                    </div>
                </div>
                <InputError :message="form.errors.gambar_sampul" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton @click="emit('close')">Batal</SecondaryButton>
                <PrimaryButton
                    :disabled="form.processing"
                    :show-icon="true"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                >
                    {{ form.processing ? "Menyimpan..." : "Simpan" }}
                </PrimaryButton>
            </div>
        </form>

        <AuditLabel tipe="beritas" :id="id" awal="Diunggah oleh" />
    </Modal>
</template>
