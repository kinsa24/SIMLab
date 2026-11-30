<script setup lang="ts">
import { ShieldCheck } from "lucide-vue-next";
</script>

<template>
    <div class="flex flex-col items-center text-center">
        <div
            class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/30"
        >
            <ShieldCheck
                class="h-7 w-7 text-emerald-600 dark:text-emerald-400"
            />
        </div>
        <h2 class="mt-4 text-xl sm:text-2xl font-medium text-slate-900 dark:text-white">
            Dokumen bebas lab dibuat
        </h2>
        <p class="mt-2 max-w-[340px] text-xs sm:text-sm text-slate-500">
            Dokumen sudah dibuka di tab baru. Kamu bisa membukanya lagi dari
            riwayat di bawah.
        </p>
    </div>
</template>
