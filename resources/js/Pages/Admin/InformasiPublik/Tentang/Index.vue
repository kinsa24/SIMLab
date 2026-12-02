<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import PageHero from "@/Components/Hero/PageHero.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import TabNav from "../TabNav.vue";
import type { TabKey } from "../tabs";
import type { PengaturanMap } from "@/types/informasiPublik";
import { validasiFoto } from "@/lib/foto";

const props = defineProps<{
    pengaturan: PengaturanMap;
    tentangGambarUrl: string | null;
}>();

const emit = defineEmits<{
    (e: "pilih", tab: TabKey): void;
}>();

const nilai = (key: string) => props.pengaturan[key] ?? "";

const form = useForm({
    tentang_judul: nilai("tentang_judul"),
    tentang_deskripsi: nilai("tentang_deskripsi"),
    tentang_gambar: null as File | null,
    hapus_tentang_gambar: false,
});

const inputGambarTentang = ref<HTMLInputElement | null>(null);
const pratinjauGambarTentang = ref<string | null>(props.tentangGambarUrl);
let urlPratinjauTentang: string | null = null;

const jumlahKarakter = computed(() => form.tentang_deskripsi.length);

function lepasPratinjauTentang(): void {
    if (urlPratinjauTentang) {
        URL.revokeObjectURL(urlPratinjauTentang);
        urlPratinjauTentang = null;
    }
}

function pilihGambarTentang(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    if (!file) {
        lepasPratinjauTentang();
        form.hapus_tentang_gambar = false;
        form.tentang_gambar = null;
        form.clearErrors("tentang_gambar");
        pratinjauGambarTentang.value = props.tentangGambarUrl;
        return;
    }

    const pesan = validasiFoto(file);

    if (pesan) {
        // Jangan kirim file yang pasti ditolak server.
        lepasPratinjauTentang();
        form.tentang_gambar = null;
        form.hapus_tentang_gambar = false;
        form.setError("tentang_gambar", pesan);
        input.value = "";
        pratinjauGambarTentang.value = props.tentangGambarUrl;
        return;
    }

    lepasPratinjauTentang();
    form.hapus_tentang_gambar = false;
    form.clearErrors("tentang_gambar");

    form.tentang_gambar = file;
    urlPratinjauTentang = URL.createObjectURL(file);
    pratinjauGambarTentang.value = urlPratinjauTentang;
}

function hapusGambarTentang(): void {
    lepasPratinjauTentang();
    form.tentang_gambar = null;
    form.hapus_tentang_gambar = true;
    form.clearErrors("tentang_gambar");
    pratinjauGambarTentang.value = null;

    if (inputGambarTentang.value) {
        inputGambarTentang.value.value = "";
    }
}

function simpan(): void {
    form.post(stafPath("/admin/informasi-publik/tentang"), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            lepasPratinjauTentang();
            form.tentang_gambar = null;
            form.hapus_tentang_gambar = false;
            pratinjauGambarTentang.value = props.tentangGambarUrl;
        },
    });
}

watch(
    () => props.tentangGambarUrl,
    (url) => {
        if (form.tentang_gambar) {
            return;
        }

        pratinjauGambarTentang.value = url;
    },
);

onBeforeUnmount(() => {
    lepasPratinjauTentang();
});
</script>

<template>
    <div>
        <div class="font-sans space-y-6">
            <PageHero
                breadcrumb="Tentang"
                title="Tentang"
                subtitle="Kelola judul, deskripsi, dan gambar section Tentang di landing page."
            />

            <TabNav active="tentang" @pilih="emit('pilih', $event)" />

            <form class="space-y-6" @submit.prevent="simpan">
                <section class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Section Tentang</h2>
                        <p class="mt-1 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                            <span class="leading-none">*</span>
                            <span>
                                Tampil di landing page tepat di bawah hero, sebelum struktur organisasi. Section disembunyikan bila ketiga
                                kolom masih kosong.
                            </span>
                        </p>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                        <div class="space-y-4">
                            <div>
                                <label for="tentang_judul" class="text-xs font-medium text-gray-700 dark:text-gray-300">Judul</label>
                                <input
                                    id="tentang_judul"
                                    v-model="form.tentang_judul"
                                    maxlength="255"
                                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-950"
                                />
                                <InputError :message="form.errors.tentang_judul" />
                            </div>

                            <div>
                                <label for="tentang_deskripsi" class="text-xs font-medium text-gray-700 dark:text-gray-300"
                                    >Deskripsi</label
                                >
                                <textarea
                                    id="tentang_deskripsi"
                                    v-model="form.tentang_deskripsi"
                                    rows="14"
                                    maxlength="5000"
                                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-xs dark:border-gray-700 dark:bg-gray-950"
                                    placeholder="Tuliskan penjelasan tentang sistem informasi manajemen laboratorium. Tekan Enter untuk memisahkan paragraf."
                                />
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ jumlahKarakter }}/5000 karakter</p>
                                <InputError :message="form.errors.tentang_deskripsi" />
                            </div>
                        </div>

                        <div>
                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">Gambar</span>
                            <div
                                class="mt-1.5 flex aspect-[4/3] w-full items-center justify-center overflow-hidden rounded-xl border border-dashed border-gray-300 bg-gray-50 dark:border-gray-700 dark:bg-gray-950"
                            >
                                <img
                                    v-if="pratinjauGambarTentang"
                                    :src="pratinjauGambarTentang"
                                    alt="Pratinjau gambar section Tentang"
                                    class="h-full w-full object-cover"
                                />
                                <span v-else class="px-4 text-center text-xs text-gray-500 dark:text-gray-400"> Belum ada gambar </span>
                            </div>

                            <input
                                ref="inputGambarTentang"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-3 block w-full text-xs text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700 dark:text-gray-300 dark:file:bg-blue-500/15 dark:file:text-blue-300"
                                @change="pilihGambarTentang"
                            />
                            <p class="mt-2 flex items-start gap-1 text-xs italic text-red-500 dark:text-red-400">
                                <span class="leading-none">*</span>
                                <span> JPG, PNG, atau WEBP; maksimal 5 MB. Gunakan gambar landscape. </span>
                            </p>

                            <button
                                v-if="pratinjauGambarTentang"
                                type="button"
                                class="mt-2 rounded-lg border border-red-200 px-3 py-1.5 text-sm text-red-600 transition-colors hover:bg-red-50 dark:border-red-900 dark:text-red-400 dark:hover:bg-red-950"
                                @click="hapusGambarTentang"
                            >
                                Hapus gambar
                            </button>

                            <InputError :message="form.errors.tentang_gambar" />
                        </div>
                    </div>
                </section>

                <AuditLabel tipe="pengaturan_tentang" :id="1" awal="Diunggah oleh" />

                <div class="flex justify-end">
                    <PrimaryButton
                        :disabled="form.processing"
                        :show-icon="true"
                        class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan" }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
