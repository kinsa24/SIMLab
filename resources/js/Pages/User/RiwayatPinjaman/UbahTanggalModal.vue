<script setup lang="ts">
import { computed, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import { CalendarDays } from "lucide-vue-next";
import { useUserRoute } from "@/composables/useUserRoute";
import { hariIniMakassar, tanggalPinjamSudahLewat } from "@/composables/usePeminjaman";
import { flashFailed } from "@/lib/flash";
import type { Peminjaman } from "@/types/models";

const props = defineProps<{
    open: boolean;
    peminjaman: Peminjaman;
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "saved"): void;
}>();

const to = useUserRoute();
const hariIni = hariIniMakassar();

const form = useForm({
    tanggal_pinjam: "",
    tanggal_rencana_kembali: "",
});

const praktikum = computed(() => props.peminjaman.tujuan === "praktikum");
const workshop = computed(() => props.peminjaman.tujuan === "workshop");
const tanggalLamaLewat = computed(() => tanggalPinjamSudahLewat(props.peminjaman));

function isiForm(): void {
    form.clearErrors();

    const pinjam = props.peminjaman.tanggal_pinjam.slice(0, 10);
    const kembali = props.peminjaman.tanggal_rencana_kembali.slice(0, 10);

    form.tanggal_pinjam = pinjam < hariIni ? hariIni : pinjam;
    form.tanggal_rencana_kembali =
        praktikum.value || kembali < form.tanggal_pinjam ? form.tanggal_pinjam : kembali;

    form.defaults();
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            isiForm();
        }
    },
    { immediate: true },
);

// Praktikum selalu sehari: tanggal kembali mengikuti tanggal pinjam.
watch(
    () => form.tanggal_pinjam,
    (pinjam) => {
        if (praktikum.value) {
            form.tanggal_rencana_kembali = pinjam;
        }
    },
);

function submit(): void {
    form.post(to("ubah-tanggal", props.peminjaman.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            if (flashFailed(page)) {
                return;
            }

            emit("saved");
            emit("close");
        },
    });
}
</script>

<template>
    <Modal
        :open="open"
        max-width="max-w-lg"
        panel-class="rounded-xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900"
        body-class="p-0"
        @close="emit('close')"
    >
        <form novalidate @submit.prevent="submit">
            <!-- Header -->
            <div class="flex items-start gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-cyan-50 text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-400"
                    aria-hidden="true"
                >
                    <CalendarDays class="h-5 w-5" />
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Tanggal Peminjaman</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Perbarui tanggal agar pengajuan dapat disetujui admin.
                    </p>
                </div>
            </div>

            <!-- Body -->
            <div class="space-y-4 px-5 py-5">
                <AlertCard v-if="tanggalLamaLewat" variant="amber" rounded="xl" padding="p-3" class="text-xs">
                    Tanggal pinjam sebelumnya sudah lewat. Pilih tanggal hari ini atau setelahnya.
                </AlertCard>

                <div>
                    <InputLabel for="ubah-tanggal-pinjam" value="Tanggal Peminjaman" required />

                    <input
                        id="ubah-tanggal-pinjam"
                        v-model="form.tanggal_pinjam"
                        type="date"
                        :min="hariIni"
                        class="mt-1.5 h-11 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90"
                    />

                    <InputError :message="form.errors.tanggal_pinjam" />
                </div>

                <div v-if="!praktikum">
                    <InputLabel for="ubah-tanggal-kembali" value="Tanggal Rencana Kembali" required />

                    <input
                        id="ubah-tanggal-kembali"
                        v-model="form.tanggal_rencana_kembali"
                        type="date"
                        :min="form.tanggal_pinjam"
                        class="mt-1.5 h-11 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-800 dark:bg-gray-900 dark:text-white/90"
                    />

                    <p v-if="workshop" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Workshop tanpa batas maksimal peminjaman.
                    </p>

                    <InputError :message="form.errors.tanggal_rencana_kembali" />
                </div>

                <p v-else class="text-xs text-gray-500 dark:text-gray-400">
                    Praktikum maksimal 1 hari. Tanggal kembali otomatis sama dengan tanggal pinjam.
                </p>
            </div>

            <!-- Footer -->
            <div
                class="flex flex-col-reverse gap-2 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:flex-row sm:justify-end dark:border-gray-800 dark:bg-white/[0.02]"
            >
                <button
                    type="button"
                    class="inline-flex w-full items-center justify-center rounded-md border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 sm:w-auto"
                    @click="emit('close')"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-md !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2 text-xs font-semibold !text-white shadow-sm transition duration-150 ease-in-out hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-gray-400/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                >
                    {{ form.processing ? "Menyimpan..." : "Simpan Tanggal" }}
                </button>
            </div>
        </form>
    </Modal>
</template>
