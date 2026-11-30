<script setup lang="ts">
import type { InertiaForm } from "@inertiajs/vue3";
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import type { PanduanForm } from "./composables/usePanduan";

const props = defineProps<{
    open: boolean;
    mode: "create" | "edit";
    /** Id panduan yang sedang diedit; kosong saat mode tambah. */
    id?: number | null;
    form: InertiaForm<PanduanForm>;
    punyaFile: boolean;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();

function pilihFile(event: Event) {
    const input = event.target as HTMLInputElement;
    props.form.file = input.files?.[0] ?? null;

    if (props.form.file) {
        props.form.hapus_file = false;
    }
}
</script>

<template>
    <Modal :open="open" @close="emit('close')">
        <h2 class="mb-4 text-base font-semibold text-gray-900 sm:text-lg dark:text-gray-100">
            {{ mode === "create" ? "Tambah Panduan" : "Edit Panduan" }}
        </h2>

        <form class="space-y-4 [&_label]:text-[13px] [&_input]:text-xs" @submit.prevent="emit('submit')">
            <div>
                <InputLabel for="judul_panduan" value="Judul Panduan" required />
                <TextInput
                    id="judul_panduan"
                    v-model="form.judul"
                    type="text"
                    class="mt-1.5 block w-full"
                    autofocus
                    placeholder="Contoh: Panduan Registrasi"
                />
                <InputError :message="form.errors.judul" />
            </div>

            <div>
                <InputLabel for="urutan_panduan" value="Urutan Tampil" required />
                <input
                    id="urutan_panduan"
                    v-model.number="form.urutan"
                    type="number"
                    min="0"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900"
                />
                <InputError :message="form.errors.urutan" />
            </div>

            <div>
                <InputLabel for="file_panduan" value="File PDF" />
                <input
                    id="file_panduan"
                    type="file"
                    accept="application/pdf"
                    class="mt-1.5 block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                    @change="pilihFile"
                />
                <p v-if="punyaFile && !form.file" class="mt-1 text-xs text-gray-500">
                    File PDF sudah ada. Pilih file baru untuk menggantinya.
                </p>
                <InputError :message="form.errors.file" />
            </div>

            <label v-if="punyaFile && mode === 'edit'" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                <input v-model="form.hapus_file" type="checkbox" class="rounded border-gray-300 text-blue-600" />
                Hapus file PDF (item tampil "Segera hadir")
            </label>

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

        <AuditLabel tipe="panduans" :id="id" awal="Diunggah oleh" />
    </Modal>
</template>
