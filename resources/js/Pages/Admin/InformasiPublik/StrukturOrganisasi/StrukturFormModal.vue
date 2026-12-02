<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { InertiaForm } from "@inertiajs/vue3";
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import type { StrukturForm } from "./composables/useStruktur";
import { validasiFoto } from "@/lib/foto";

const props = defineProps<{
    open: boolean;
    mode: "create" | "edit";
    /** Id anggota struktur yang sedang diedit; kosong saat mode tambah. */
    id?: number | null;
    form: InertiaForm<StrukturForm>;
    currentFotoUrl: string | null;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();

const inputFoto = ref<HTMLInputElement | null>(null);
const pratinjauFoto = ref<string | null>(null);
const urlPratinjauFoto = computed(() => pratinjauFoto.value ?? props.currentFotoUrl);
let objectUrlFoto: string | null = null;

function lepasPratinjauFoto() {
    if (objectUrlFoto) {
        URL.revokeObjectURL(objectUrlFoto);
        objectUrlFoto = null;
    }

    pratinjauFoto.value = null;
}

function pilihFoto(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    lepasPratinjauFoto();

    if (!file) {
        props.form.foto = null;
        props.form.clearErrors("foto");
        return;
    }

    const pesan = validasiFoto(file);

    if (pesan) {
        // Jangan kirim file yang pasti ditolak server.
        props.form.foto = null;
        props.form.setError("foto", pesan);
        input.value = "";
        return;
    }

    props.form.clearErrors("foto");
    props.form.foto = file;
    objectUrlFoto = URL.createObjectURL(file);
    pratinjauFoto.value = objectUrlFoto;
}

watch(
    () => props.open,
    (open) => {
        if (!open) {
            lepasPratinjauFoto();
            if (inputFoto.value) inputFoto.value.value = "";
        }
    },
);

onBeforeUnmount(lepasPratinjauFoto);
</script>

<template>
    <Modal :open="open" @close="emit('close')">
        <h2 class="mb-4 text-base font-semibold text-gray-900 sm:text-lg dark:text-gray-100">
            {{ mode === "create" ? "Tambah" : "Edit" }}
        </h2>

        <form class="space-y-4 [&_label]:text-[13px] [&_input]:text-xs" @submit.prevent="emit('submit')">
            <div>
                <InputLabel for="nama" value="Nama" required />
                <TextInput id="nama" v-model="form.nama" type="text" class="mt-1.5 block w-full" autofocus placeholder="Nama lengkap" />
                <InputError :message="form.errors.nama" />
            </div>

            <div>
                <InputLabel for="jabatan" value="Jabatan" required />
                <TextInput
                    id="jabatan"
                    v-model="form.jabatan"
                    type="text"
                    class="mt-1.5 block w-full"
                    placeholder="Contoh: Kepala Laboratorium"
                />
                <InputError :message="form.errors.jabatan" />
            </div>

            <div>
                <InputLabel for="urutan" value="Urutan Tampil" required />
                <input
                    id="urutan"
                    v-model.number="form.urutan"
                    type="number"
                    min="0"
                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900"
                />
                <InputError :message="form.errors.urutan" />
            </div>

            <div>
                <InputLabel for="foto" value="Foto" />
                <div class="mt-1.5 flex items-center gap-4">
                    <div class="flex h-24 w-32 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">
                        <img
                            v-if="urlPratinjauFoto"
                            :src="urlPratinjauFoto"
                            alt="Pratinjau foto struktur organisasi"
                            class="h-full w-full object-contain"
                        >
                        <span v-else class="text-xs text-gray-500">Belum ada foto</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <input
                            ref="inputFoto"
                            id="foto"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                            @change="pilihFoto"
                        />
                        <p class="mt-2 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span> JPG, PNG, atau WEBP; maksimal 5 MB. </span>
                        </p>
                    </div>
                </div>
                <InputError :message="form.errors.foto" />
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

        <AuditLabel tipe="struktur_organisasis" :id="id" awal="Diunggah oleh" />
    </Modal>
</template>
