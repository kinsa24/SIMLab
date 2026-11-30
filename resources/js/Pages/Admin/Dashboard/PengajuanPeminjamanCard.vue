<script setup lang="ts">
import { computed } from "vue";
import { Hourglass } from "lucide-vue-next";
import type { PengajuanMenunggu } from "@/types/models";
import { useWelcomeAnim } from "./composables/useWelcomeAnim";
import { useCountUp } from "./composables/useCountUp";

const props = defineProps<{
    pengajuanMenunggu: PengajuanMenunggu;
}>();

const { welcome } = useWelcomeAnim();
const { nilai: menungguAnim } = useCountUp(() => props.pengajuanMenunggu.menunggu, () => welcome.value);

const adaAntrean = computed(() => props.pengajuanMenunggu.menunggu > 0);
</script>

<template>
    <div
        class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
    >
        <div class="flex items-center justify-between">
            <p class="text-base font-semibold text-gray-800 dark:text-white/90">Pengajuan Peminjaman</p>

            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400"
            >
                <Hourglass class="h-5 w-5" />
            </div>
        </div>

        <p class="mt-0.5 text-base font-bold leading-tight text-gray-900 dark:text-white sm:text-lg lg:text-xl">
            {{ menungguAnim }}
        </p>

        <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-400 sm:text-xs">
            {{ adaAntrean ? "Menunggu persetujuan" : "Tidak ada antrean" }}
        </p>
    </div>
</template>