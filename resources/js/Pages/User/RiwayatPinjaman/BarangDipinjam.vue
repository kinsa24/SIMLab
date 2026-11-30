<script setup lang="ts">
import StatusBadge from "@/Components/Badge/StatusBadge.vue";
import type { PeminjamanDetail } from "@/types/models";

defineProps<{
    details: PeminjamanDetail[];
    headerStatus: string;
}>();
</script>

<template>
    <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">
        <span class="text-[13px] font-semibold text-gray-800 dark:text-white/90">Barang</span>

        <ul class="mt-3 space-y-2">
            <li
                v-for="item in details"
                :key="item.id"
                class="flex min-w-0 flex-col gap-2 rounded-xl border border-gray-200 px-3.5 py-2.5 sm:flex-row sm:items-center sm:justify-between sm:gap-3 dark:border-gray-800"
            >
                <div class="min-w-0">
                    <p class="truncate text-xs font-medium text-gray-800 dark:text-white/90">
                        {{ item.barang?.nama_barang }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                        {{ item.barang?.kode_barang }}
                        <template v-if="item.barang?.jenis"> · {{ item.barang.jenis.nama_jenis }}</template>
                    </p>
                </div>

                <div class="flex min-w-0 flex-wrap items-center gap-2 sm:shrink-0 sm:gap-3">
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ item.jumlah }} {{ item.barang?.satuan?.nama_satuan }}
                    </span>
                    <StatusBadge
                        :status="item.status"
                        :header-status="headerStatus"
                        variant="item"
                        class="whitespace-nowrap"
                    />
                </div>
            </li>

            <li v-if="!details.length" class="py-4 text-center text-xs text-gray-400">Belum ada barang.</li>
        </ul>
    </div>
</template>
