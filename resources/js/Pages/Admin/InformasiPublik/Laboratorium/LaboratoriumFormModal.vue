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
import BarangImage from "@/Components/Image/BarangImage.vue";
import { MAX_FOTO_MB, validasiFoto } from "@/lib/foto";
import type { LaboratoriumLandingForm } from "./composables/useLaboratoriumLanding";

const props = defineProps<{
    open: boolean;
    mode: "create" | "edit";
    /** Id baris yang sedang diedit; kosong saat mode tambah. */
    id?: number | null;
    form: InertiaForm<LaboratoriumLandingForm>;
    punyaFoto: boolean;
    currentFotoUrl: string | null;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();

const inputFoto = ref<HTMLInputElement | null>(null);
const pratinjauFoto = ref<string | null>(null);
let urlObjekFoto: string | null = null;

function lepasPratinjauFoto() {
    if (urlObjekFoto) {
        URL.revokeObjectURL(urlObjekFoto);
        urlObjekFoto = null;
    }
}

function pilihFoto(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (!file) {
        lepasPratinjauFoto();
        props.form.hapus_foto = false;
        props.form.foto = null;
        props.form.clearErrors("foto");
        pratinjauFoto.value = props.currentFotoUrl;
        return;
    }

    const pesan = validasiFoto(file);

    if (pesan) {
        // Jangan kirim file yang pasti ditolak server.
        lepasPratinjauFoto();
        props.form.foto = null;
        props.form.hapus_foto = false;
        props.form.setError("foto", pesan);
        input.value = "";
        pratinjauFoto.value = props.currentFotoUrl;
        return;
    }

    lepasPratinjauFoto();
    props.form.hapus_foto = false;
    props.form.clearErrors("foto");

    props.form.foto = file;
    urlObjekFoto = URL.createObjectURL(file);
    pratinjauFoto.value = urlObjekFoto;
}

function hapusFoto() {
    lepasPratinjauFoto();
    props.form.foto = null;
    props.form.hapus_foto = true;
    props.form.clearErrors("foto");
    pratinjauFoto.value = null;

    if (inputFoto.value) {
        inputFoto.value.value = "";
    }
}

// Sinkronkan pratinjau dengan foto baris yang sedang diedit saat modal dibuka,
// dan bersihkan object URL saat modal ditutup.
watch(
    () => props.open,
    (open) => {
        lepasPratinjauFoto();

        if (!open) {
            pratinjauFoto.value = null;
            return;
        }

        pratinjauFoto.value = props.currentFotoUrl;
    },
);

onBeforeUnmount(lepasPratinjauFoto);

/** Spasi tidak dihitung terhadap batas 120 karakter. */
const jumlahKarakterDeskripsi = computed(() => props.form.deskripsi.replace(/\s/g, "").length);
</script>

<template>
    <Modal :open="open" max-width="max-w-3xl" @close="emit('close')">
        <h2 class="mb-4 text-base font-semibold text-gray-900 sm:text-lg dark:text-gray-100">
            {{ mode === "create" ? "Tambah Laboratorium" : "Edit Laboratorium" }}
        </h2>

        <form class="space-y-4 [&_label]:text-[13px] [&_input]:text-xs" @submit.prevent="emit('submit')">
            <!-- Dua kolom: kiri = data teks (lega), kanan = foto (lebar tetap). Di layar kecil menumpuk ke bawah. -->
            <div class="grid grid-cols-1 items-start gap-6 sm:grid-cols-[minmax(0,1fr)_16rem]">
                <!-- Kolom kiri -->
                <div class="space-y-4">
                    <div>
                        <InputLabel for="nama_lab_landing" value="Nama Laboratorium" required />
                        <TextInput
                            id="nama_lab_landing"
                            v-model="form.nama_lab"
                            type="text"
                            class="mt-1.5 block w-full"
                            autofocus
                            placeholder="Contoh: Laboratorium Sistem Cerdas"
                        />
                        <InputError :message="form.errors.nama_lab" />
                    </div>

                    <div>
                        <InputLabel for="urutan_lab_landing" value="Urutan Tampil" />
                        <input
                            id="urutan_lab_landing"
                            v-model.number="form.urutan"
                            type="number"
                            min="0"
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900"
                        />
                        <InputError :message="form.errors.urutan" />
                    </div>

                    <div>
                        <InputLabel for="deskripsi_lab_landing" value="Deskripsi" />
                        <textarea
                            id="deskripsi_lab_landing"
                            v-model="form.deskripsi"
                            rows="3"
                            class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-900"
                            placeholder="Deskripsi singkat tentang laboratorium"
                        />
                        <p class="mt-1 text-xs" :class="jumlahKarakterDeskripsi > 120 ? 'text-red-600 dark:text-red-400' : 'text-gray-500'">
                            {{ jumlahKarakterDeskripsi }}/120 karakter (spasi tidak dihitung)
                        </p>
                        <InputError :message="form.errors.deskripsi" />
                    </div>
                </div>

                <!-- Kolom kanan: foto -->
                <div>
                    <InputLabel for="foto_lab_landing" value="Foto Laboratorium" />

                    <div class="mt-1.5 space-y-2">
                        <div class="overflow-hidden rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                            <BarangImage :src="pratinjauFoto" alt="Pratinjau foto laboratorium" icon-class="h-8 w-8" :blur="false" />
                        </div>

                        <p class="text-[11px] italic text-gray-500 dark:text-gray-400">
                            Sebaiknya gunakan gambar landscape (lebar lebih besar dari tinggi).
                        </p>

                        <input
                            id="foto_lab_landing"
                            ref="inputFoto"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                            @change="pilihFoto"
                        />
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">JPG, PNG, atau WEBP; maksimal {{ MAX_FOTO_MB }} MB.</p>

                        <button
                            v-if="pratinjauFoto"
                            type="button"
                            class="rounded-md border border-red-200 px-2 py-1 text-[11px] text-red-600 transition-colors hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950"
                            @click="hapusFoto"
                        >
                            Hapus foto
                        </button>
                        <InputError :message="form.errors.foto" />
                    </div>
                </div>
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

        <AuditLabel tipe="laboratorium_landings" :id="id" awal="Diunggah oleh" />
    </Modal>
</template>
