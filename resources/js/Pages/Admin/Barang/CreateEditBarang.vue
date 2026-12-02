<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import InputError from "@/Components/Input/InputError.vue";
import BarangImage from "@/Components/Image/BarangImage.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/Components/Select";
import { useBarang, type JenisBarang, type Kategori, type Satuan, type Laboratorium } from "./composables/useBarang";
import { validasiFoto } from "@/lib/foto";

const props = defineProps<{
    open: boolean;
    mode: "create" | "edit";
    /** Id barang yang sedang diedit; kosong saat mode tambah. */
    id?: number | null;
    form: ReturnType<typeof useBarang>["form"];
    jenisBarangs: JenisBarang[];
    kategoris: Kategori[];
    satuans: Satuan[];
    laboratoriums: Laboratorium[];
    gambarUrl: string | null;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();

const inputGambar = ref<HTMLInputElement | null>(null);
const pratinjauGambar = ref<string | null>(null);
let urlObjek: string | null = null;

function lepasPratinjau(): void {
    if (urlObjek) {
        URL.revokeObjectURL(urlObjek);
        urlObjek = null;
    }
}

function pilihGambar(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (!file) {
        lepasPratinjau();
        props.form.hapus_gambar = false;
        props.form.gambar = null;
        props.form.clearErrors("gambar");
        pratinjauGambar.value = props.gambarUrl;
        return;
    }

    const pesan = validasiFoto(file);

    if (pesan) {
        // Jangan kirim file yang pasti ditolak server.
        lepasPratinjau();
        props.form.gambar = null;
        props.form.hapus_gambar = false;
        props.form.setError("gambar", pesan);
        input.value = "";
        pratinjauGambar.value = props.gambarUrl;
        return;
    }

    lepasPratinjau();
    props.form.hapus_gambar = false;
    props.form.clearErrors("gambar");

    props.form.gambar = file;
    urlObjek = URL.createObjectURL(file);
    pratinjauGambar.value = urlObjek;
}

function hapusGambar(): void {
    lepasPratinjau();
    props.form.gambar = null;
    props.form.hapus_gambar = true;
    props.form.clearErrors("gambar");
    pratinjauGambar.value = null;

    if (inputGambar.value) {
        inputGambar.value.value = "";
    }
}

watch(
    () => props.open,
    (open) => {
        lepasPratinjau();

        if (!open) {
            pratinjauGambar.value = null;
            return;
        }

        pratinjauGambar.value = props.gambarUrl;
    },
);

onBeforeUnmount(lepasPratinjau);
</script>

<template>
    <Modal :open="open" max-width="max-w-lg" @close="emit('close')">
        <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
            {{ mode === "create" ? "Tambah Barang" : "Edit Barang" }}
        </h2>

        <form @submit.prevent="emit('submit')" class="space-y-4">
            <div>
                <InputLabel for="nama_barang" value="Nama Barang" required />
                <TextInput
                    id="nama_barang"
                    v-model="form.nama_barang"
                    type="text"
                    class="mt-1.5 block w-full"
                    autofocus
                    placeholder="Contoh: Arduino Uno"
                />
                <InputError :message="form.errors.nama_barang" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="jenis_id" value="Jenis Barang" required />
                    <Select v-model="form.jenis_id">
                        <SelectTrigger id="jenis_id" class="mt-1.5">
                            <SelectValue placeholder="Pilih jenis barang" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem class="text-xs" v-for="opt in jenisBarangs" :key="opt.id" :value="opt.id">
                                {{ opt.nama_jenis }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.jenis_id" />
                </div>

                <div>
                    <InputLabel for="kategori_id" value="Kategori Barang" required />
                    <Select v-model="form.kategori_id">
                        <SelectTrigger id="kategori_id" class="mt-1.5">
                            <SelectValue placeholder="Pilih kategori barang" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem class="text-xs" v-for="opt in kategoris" :key="opt.id" :value="opt.id">
                                {{ opt.nama_kategori }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.kategori_id" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="satuan_id" value="Satuan" required />
                    <Select v-model="form.satuan_id">
                        <SelectTrigger id="satuan_id" class="mt-1.5">
                            <SelectValue placeholder="Pilih satuan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem class="text-xs" v-for="opt in satuans" :key="opt.id" :value="opt.id">
                                {{ opt.nama_satuan }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.satuan_id" />
                </div>

                <div>
                    <InputLabel for="laboratorium_id" value="Laboratorium" required />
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
            </div>

            <div>
                <InputLabel for="spesifikasi" value="Spesifikasi" />
                <textarea
                    id="spesifikasi"
                    v-model="form.spesifikasi"
                    rows="3"
                    placeholder="Contoh: ESP32 USB C 30 PIN, Dual Core WiFi Bluetooth"
                    class="mt-1.5 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-indigo-300 focus:outline-none focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                />
                <InputError :message="form.errors.spesifikasi" />
            </div>

            <div>
                <InputLabel for="gambar" value="Gambar" />
                <div class="mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-start">
                    <div
                        class="w-full max-w-[240px] shrink-0 overflow-hidden rounded-lg border border-dashed border-gray-300 dark:border-gray-700"
                    >
                        <BarangImage :src="pratinjauGambar" alt="Pratinjau gambar barang" icon-class="h-8 w-8" :blur="false" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <input
                            id="gambar"
                            ref="inputGambar"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                            @change="pilihGambar"
                        />
                        <p class="mt-1 flex items-start gap-1 text-[11px] italic text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span>JPG, PNG, atau WEBP; maksimal 5 MB.</span>
                        </p>

                        <button
                            v-if="pratinjauGambar"
                            type="button"
                            class="mt-1.5 rounded-md border border-red-200 px-2 py-1 text-[11px] text-red-600 transition-colors hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950"
                            @click="hapusGambar"
                        >
                            Hapus gambar
                        </button>
                        <InputError :message="form.errors.gambar" />
                    </div>
                </div>
            </div>

            <p v-if="mode === 'create'" class="flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                <span class="leading-none">*</span>
                <span> Stok awal otomatis 0 — tambah stok lewat menu Pengadaan. </span>
            </p>
            <!-- <p v-else class="text-xs text-gray-400 dark:text-gray-500">
                Mengubah kategori akan membuat kode barang baru mengikuti prefix kategori.
            </p> -->

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton
                    class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                    @click="emit('close')"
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

        <AuditLabel tipe="barangs" :id="id" />
    </Modal>
</template>
