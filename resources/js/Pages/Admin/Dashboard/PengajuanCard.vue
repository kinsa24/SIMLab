<script setup lang="ts">
import { computed } from "vue";
import { ArrowRight, ClipboardList, TrendingDown, TrendingUp } from "lucide-vue-next";
import type { PengajuanBulanIni } from "@/types/models";
import { useWelcomeAnim } from "./composables/useWelcomeAnim";
import { useCountUp } from "./composables/useCountUp";

const props = defineProps<{
    pengajuan: PengajuanBulanIni;
}>();

const { welcome } = useWelcomeAnim();
const { nilai: jumlahAnim } = useCountUp(() => props.pengajuan.jumlah, () => welcome.value);
const { nilai: persenAnim } = useCountUp(() => props.pengajuan.persen ?? 0, () => welcome.value && props.pengajuan.persen !== null);

const kosong = computed(() => props.pengajuan.jumlah === 0);

// kosong | naik | turun | sama (bulan lalu 0 dianggap 0%)
const kondisi = computed(() => {
    if (kosong.value) return "kosong";
    const { persen } = props.pengajuan;
    if (persen === null) return "sama";
    if (persen > 0) return "naik";
    if (persen < 0) return "turun";
    return "sama";
});

const pillClass = computed(() => {
    switch (kondisi.value) {
        case "naik":
            return "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400";
        case "turun":
            return "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
        default:
            return "bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-300";
    }
});

const pillText = computed(() => {
    const { persen } = props.pengajuan;
    switch (kondisi.value) {
        case "kosong":
            return "−";
        case "sama":
            return "0%";
        default: {
            // naik → +200%, turun → -83% (pakai nilai animasi saat welcome)
            const n = welcome.value ? persenAnim.value : (persen ?? 0);
            return `${n > 0 ? "+" : ""}${n}%`;
        }
    }
});

const arrowIcon = computed(() => {
    switch (kondisi.value) {
        case "naik":
            return TrendingUp;
        case "turun":
            return TrendingDown;
        default:
            return ArrowRight;
    }
});
</script>

<template>
    <div
        class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm transition-shadow sm:p-5 dark:border-gray-800 dark:bg-gray-900"
    >
        <div class="flex items-center justify-between">
            <p class="text-base font-semibold text-gray-800 dark:text-white/90">Peminjaman Bulan Ini</p>

            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
            >
                <ClipboardList class="h-5 w-5" />
            </div>
        </div>

        <p class="mt-0.5 text-base font-bold leading-tight text-gray-900 dark:text-white sm:text-lg lg:text-xl">
            {{ jumlahAnim }}
        </p>

        <div class="mt-2 flex flex-wrap items-center gap-2">
            <span
                class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-[9px] font-medium whitespace-nowrap sm:text-[10px]"
                :class="pillClass"
            >
                <component :is="arrowIcon" v-if="kondisi !== 'kosong'" class="h-3.5 w-3.5" />
                {{ pillText }}
            </span>
            <span class="text-[9px] text-gray-500 dark:text-gray-400 sm:text-[10px]">
                {{ kosong ? "Belum ada pengajuan" : "dibanding bulan lalu" }}
            </span>
        </div>
    </div>
</template>