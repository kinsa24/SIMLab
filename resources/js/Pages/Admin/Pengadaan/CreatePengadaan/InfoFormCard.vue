<script setup lang="ts">
import { computed } from "vue";
import SurfaceCard from "@/Components/Card/SurfaceCard.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import PeriodeSelect from "@/Components/Select/PeriodeSelect.vue";
import { CalendarDays, CalendarRange, Wallet, Package, Boxes, CircleCheck } from "lucide-vue-next";
import type { Pengadaan } from "@/types/models";

const props = withDefaults(
    defineProps<{
        tanggal: string;
        periode: string;
        sumber: string;
        /** Status pengadaan (badge), hanya tampil di mode view. */
        status?: Pengadaan["status"];
        errors?: Partial<Record<"tanggal" | "periode" | "sumber", string>>;
        /** Ringkasan barang (hanya tampil di mode view): jumlah baris barang. */
        totalBarang?: number;
        /** Ringkasan barang (hanya tampil di mode view): total kuantitas. */
        volume?: number;
        /**
         * create = tanggal/periode/sumber bisa diisi,
         * draft  = hanya sumber dana yang bisa diubah,
         * view   = semua terkunci (pengadaan selesai).
         */
        mode?: "create" | "draft" | "view";
    }>(),
    {
        status: "draft",
        errors: () => ({}),
        totalBarang: 0,
        volume: 0,
        mode: "create",
    },
);

const emit = defineEmits<{
    (e: "update:tanggal", value: string): void;
    (e: "update:periode", value: string): void;
    (e: "update:sumber", value: string): void;
}>();

const isCreate = computed(() => props.mode === "create");
const isView = computed(() => props.mode === "view");
const sumberEditable = computed(() => props.mode !== "view");

const inputClass =
    "mt-1.5 block w-full rounded-lg px-3 py-2 text-sm text-gray-800 dark:!text-white/90 disabled:cursor-not-allowed disabled:opacity-70";

// Label mode "view": teks kecil dengan ikon di kiri (pola Informasi Peminjaman).
const labelViewClass = "flex items-center gap-1.5 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400";

// Nilai mode "view": seragam untuk semua kolom agar rapi. `pl-5` (20px =
// lebar ikon 14px + gap 6px) menyamakan awal nilai dengan awal teks label,
// bukan dengan ikon. `text-xs` = 12px; tanpa `truncate` + `break-words`
// agar nilai panjang (mis. tanggal + jam) turun ke baris berikutnya, bukan
// terpotong menjadi "...".
const valueViewClass = "mt-1.5 pl-5 text-xs font-medium break-words text-gray-800 dark:text-white/90";

// Badge status mengikuti halaman utama Pengadaan: Draft (amber) / Selesai (hijau).
const statusInfo = computed(() =>
    props.status === "selesai"
        ? { label: "Selesai", class: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400" }
        : { label: "Draft", class: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400" },
);
</script>

<template>
    <SurfaceCard>
        <!-- Selesai: data final ditampilkan sebagai teks, tanpa input.
             Mobile: 2 kolom, tablet: 3 kolom (2 baris), layar lebar: 6 kolom (1 baris). -->
        <div class="grid grid-cols-2 gap-x-10 gap-y-5 sm:grid-cols-3 xl:grid-cols-6 xl:gap-x-12" v-if="isView">
            <div class="min-w-0">
                <p :class="labelViewClass">
                    <CalendarDays class="size-3.5 shrink-0" aria-hidden="true" />
                    Tanggal masuk
                </p>
                <p :class="valueViewClass">{{ tanggal }}</p>
            </div>

            <div class="min-w-0">
                <p :class="labelViewClass">
                    <CalendarRange class="size-3.5 shrink-0" aria-hidden="true" />
                    Periode
                </p>
                <p :class="valueViewClass">{{ periode }}</p>
            </div>

            <div class="min-w-0">
                <p :class="labelViewClass">
                    <Wallet class="size-3.5 shrink-0" aria-hidden="true" />
                    Sumber dana
                </p>
                <p :class="valueViewClass">{{ sumber || "-" }}</p>
            </div>

            <div class="min-w-0">
                <p :class="labelViewClass">
                    <Package class="size-3.5 shrink-0" aria-hidden="true" />
                    Total Barang
                </p>
                <p :class="[valueViewClass, 'tabular-nums']">{{ totalBarang }} barang</p>
            </div>

            <div class="min-w-0">
                <p :class="labelViewClass">
                    <Boxes class="size-3.5 shrink-0" aria-hidden="true" />
                    Volume
                </p>
                <p :class="[valueViewClass, 'tabular-nums']">{{ volume }} volume</p>
            </div>

            <div class="min-w-0">
                <p :class="labelViewClass">
                    <CircleCheck class="size-3.5 shrink-0" aria-hidden="true" />
                    Status
                </p>
                <p class="mt-1.5 pl-5">
                    <span class="inline-flex items-center rounded-lg px-2 py-1 text-xs" :class="statusInfo.class">
                        {{ statusInfo.label }}
                    </span>
                </p>
            </div>
        </div>

        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <!-- Tanggal masuk -->
            <div>
                <InputLabel for="tanggal" value="Tanggal masuk" :required="isCreate" :icon="CalendarDays" />

                <TextInput
                    id="tanggal"
                    :model-value="tanggal"
                    type="datetime-local"
                    :disabled="!isCreate"
                    :class="inputClass"
                    @update:model-value="emit('update:tanggal', $event)"
                />

                <InputError :message="errors.tanggal" />
            </div>

            <!-- Periode -->
            <div>
                <InputLabel for="periode" value="Periode" :required="isCreate" :icon="CalendarRange" />

                <PeriodeSelect v-if="isCreate" id="periode" :model-value="periode" @update:model-value="emit('update:periode', $event)" />
                <TextInput v-else id="periode" :model-value="periode" disabled :class="inputClass" />

                <InputError :message="errors.periode" />
            </div>

            <!-- Sumber dana: diketik manual, bukan dropdown -->
            <div>
                <InputLabel for="sumber" value="Sumber dana" :required="sumberEditable" :icon="Wallet" />

                <TextInput
                    id="sumber"
                    :model-value="sumber"
                    type="text"
                    :disabled="!sumberEditable"
                    :class="inputClass"
                    placeholder="Contoh: PNBP"
                    @update:model-value="emit('update:sumber', $event)"
                />

                <InputError :message="errors.sumber" />
            </div>
        </div>
    </SurfaceCard>
</template>
