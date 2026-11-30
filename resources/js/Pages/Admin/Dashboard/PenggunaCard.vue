<script setup lang="ts">
import { computed } from "vue";
import { Users } from "lucide-vue-next";
import type { PenggunaRingkas } from "@/types/models";
import { useWelcomeAnim } from "./composables/useWelcomeAnim";
import { useCountUp } from "./composables/useCountUp";

const props = defineProps<{
    pengguna: PenggunaRingkas;
}>();

const { welcome } = useWelcomeAnim();
const { nilai: totalAnim } = useCountUp(() => props.pengguna.total, () => welcome.value);

/** Pemisah ribuan gaya Indonesia (1.248). */
const pemisahRibuan = new Intl.NumberFormat("id-ID");
const totalTeks = computed(() => pemisahRibuan.format(totalAnim.value));
</script>

<template>
    <div
        class="flex h-full flex-col rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-gray-900"
    >
        <div class="flex items-center justify-between">
            <p class="text-base font-semibold text-gray-800 dark:text-white/90">Total Users</p>

            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-500/10 text-violet-600 dark:bg-violet-500/15 dark:text-violet-400"
            >
                <Users class="h-5 w-5" />
            </div>
        </div>

        <p class="mt-0.5 text-base font-bold leading-tight text-gray-900 dark:text-white sm:text-lg lg:text-xl">
            {{ totalTeks }}
        </p>

        <p class="mt-1 text-[9px] text-gray-500 dark:text-gray-400 sm:text-xs">Total Mahasiswa dan Dosen</p>
    </div>
</template>
