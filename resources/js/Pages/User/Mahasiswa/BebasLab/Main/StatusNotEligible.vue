<script setup lang="ts">
import { ShieldAlert, RefreshCw } from "lucide-vue-next";
import { Button } from "@/Components/ui/button";

defineProps<{
    jumlahBelumKembali: number;
}>();

defineEmits<{
    (e: "recheck"): void;
}>();
</script>

<template>
    <div class="flex flex-col items-center text-center">
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/30">
            <ShieldAlert class="h-7 w-7 text-amber-600 dark:text-amber-400" />
        </div>
        <h2 class="mt-4 text-xl sm:text-2xl font-medium text-slate-900 dark:text-white">Belum memenuhi syarat</h2>
        <p class="mt-2 max-w-[340px] text-xs sm:text-sm text-slate-500">
            Kamu masih punya {{ jumlahBelumKembali }} barang yang belum dikembalikan.
        </p>

        <Button
            type="button"
            variant="cancel"
            class="mt-6 text-slate-700 hover:text-slate-700 dark:hover:text-slate-300"
            @click="$emit('recheck')"
        >
            <RefreshCw class="h-4 w-4" />
            Cek ulang
        </Button>
    </div>
</template>
