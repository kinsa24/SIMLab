<script setup lang="ts">
import { BarChart3 } from "lucide-vue-next";
import type { FeedbackRekap } from "@/types/models";
import { perluPerhatian } from "./kepuasan";

defineProps<{
    rekap: FeedbackRekap[];
}>();

const desimal = (nilai: number) => nilai.toFixed(1).replace(".", ",");

/** Warna bar mengikuti rata-rata: rendah merah, sedang amber, tinggi emerald. */
const warnaBar = (rata: number) => {
    if (rata <= 2) return "bg-red-500";
    if (rata < 4) return "bg-amber-500";
    return "bg-emerald-500";
};
</script>

<template>
    <section class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center gap-2.5 border-b border-gray-200 px-4 py-3 dark:border-gray-800">
            <BarChart3 class="size-4 text-gray-500 dark:text-gray-400" aria-hidden="true" />
            <div>
                <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90">Rekap Kepuasan per Kategori</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Diurutkan dari kepuasan terendah, agar yang perlu diperbaiki muncul lebih dulu.
                </p>
            </div>
        </div>

        <!-- Empty state -->
        <div v-if="!rekap.length" class="px-4 py-10 text-center text-xs text-gray-400">Belum ada data feedback.</div>

        <!-- Daftar rekap -->
        <ul v-else class="divide-y divide-gray-100 dark:divide-gray-800">
            <li v-for="item in rekap" :key="item.id" class="flex flex-wrap items-center gap-x-3 gap-y-1.5 px-4 py-3 sm:flex-nowrap">
                <span class="min-w-0 flex-1 truncate text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ item.nama }}
                    <span
                        v-if="perluPerhatian(item.rata)"
                        class="ml-1.5 inline-flex items-center rounded-md bg-red-500/10 px-1.5 py-0.5 text-[10px] font-medium text-red-600 dark:bg-red-500/15 dark:text-red-400"
                    >
                        Perlu perhatian
                    </span>
                </span>

                <div class="h-2 w-full min-w-24 flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800 sm:w-auto">
                    <div
                        class="h-full rounded-full transition-all"
                        :class="warnaBar(item.rata)"
                        :style="{ width: `${Math.max(0, Math.min(100, (item.rata / 5) * 100))}%` }"
                    />
                </div>

                <span class="w-16 shrink-0 text-right text-sm font-semibold tabular-nums text-gray-800 dark:text-white/90">
                    {{ desimal(item.rata) }}/5
                </span>

                <span class="w-24 shrink-0 text-right text-xs text-gray-500 dark:text-gray-400"> {{ item.jumlah }} feedback </span>
            </li>
        </ul>
    </section>
</template>
