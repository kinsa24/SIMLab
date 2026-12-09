<script setup lang="ts">
import { computed, type Component } from "vue";
import { useCountUp } from "@/Pages/Admin/Dashboard/composables/useCountUp";

const TONE: Record<string, string> = {
    blue: "bg-blue-500/10 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400",
    amber: "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400",
    red: "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400",
    green: "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400",
    indigo: "bg-indigo-500/10 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400",
};

const props = withDefaults(
    defineProps<{
        label: string;
        value: number | string;
        icon: Component;
        caption?: string;
        tone?: "blue" | "amber" | "red" | "green" | "indigo";
        valueSize?: "adaptive" | "xl";
        /** Batasi nilai jadi 1–2 baris (mis. nama kategori panjang). Kosong = tanpa batas. */
        valueLines?: 1 | 2;
    }>(),
    { caption: undefined, tone: "blue", valueSize: "adaptive", valueLines: undefined },
);

// Angka count-up saat kartu tampil (seperti kartu dashboard);
// nilai non-numerik (teks/tanggal) ditampilkan langsung tanpa animasi.
const { nilai } = useCountUp(
    () => (typeof props.value === "number" ? props.value : 0),
    () => typeof props.value === "number",
);

const displayValue = computed(() => (typeof props.value === "number" ? nilai.value : props.value));

/**
 * Ukuran nilai menyesuaikan panjang teks supaya tidak patah baris / terpotong.
 * Angka pendek (kartu halaman Barang) = besar; tanggal / periode / teks panjang
 * mengecil bertahap supaya seragam antar kartu dan tetap profesional.
 * valueSize="xl" memaksa 20px (text-xl) — dipakai halaman Detail Pengadaan.
 */
const valueClass = computed(() => {
    if (props.valueSize === "xl") return "text-xl";
    const len = String(props.value).length;
    if (len <= 8) return "text-2xl sm:text-3xl";
    if (len <= 20) return "text-base sm:text-lg";
    return "text-sm sm:text-base";
});

/** Clamp opsional supaya nilai panjang tidak menambah tinggi kartu. */
const clampClass = computed(() => {
    if (props.valueLines === 1) return "line-clamp-1";
    if (props.valueLines === 2) return "line-clamp-2";
    return "";
});
</script>

<template>
    <div
        class="flex items-start justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900 sm:p-5"
    >
        <div class="min-w-0">
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                {{ label }}
            </p>

            <p
                class="mt-2 break-words font-bold leading-tight text-gray-900 dark:text-white"
                :class="[valueClass, clampClass]"
                :title="valueLines ? String(value) : undefined"
            >
                {{ displayValue }}
            </p>

            <p v-if="caption" class="mt-1 text-[10px] leading-tight text-gray-400 dark:text-gray-500">
                {{ caption }}
            </p>
        </div>

        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl sm:h-10 sm:w-10" :class="TONE[tone]">
            <component :is="icon" class="h-4 w-4 sm:h-5 sm:w-5" />
        </span>
    </div>
</template>
