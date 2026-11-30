<script setup lang="ts">
import { ClipboardCheck } from "lucide-vue-next";
import type { PinjamanAktifRingkas } from "@/types/models";
import { useWelcomeAnim } from "./composables/useWelcomeAnim";
import { useCountUp } from "./composables/useCountUp";

const props = defineProps<{
    pinjamanAktif: PinjamanAktifRingkas;
}>();

const { welcome } = useWelcomeAnim();
const { nilai: aktifAnim } = useCountUp(() => props.pinjamanAktif.pengajuan, () => welcome.value);
</script>

<template>
    <div
        class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
    >
        <div class="flex items-center justify-between">
            <p class="text-base font-semibold text-gray-800 dark:text-white/90">Pinjaman aktif</p>

            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
            >
                <ClipboardCheck class="h-5 w-5" />
            </div>
        </div>

        <p class="mt-0.5 text-base font-bold leading-tight text-gray-900 dark:text-white sm:text-lg lg:text-xl">
            {{ aktifAnim }}
        </p>

        <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-400 sm:text-xs">Sedang dipinjam</p>
    </div>
</template>