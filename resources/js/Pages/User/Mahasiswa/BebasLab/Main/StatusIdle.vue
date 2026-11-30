<script setup lang="ts">
import { Search } from "lucide-vue-next";
import { Button } from "@/Components/ui/button";

defineEmits<{
    (e: "check"): void;
}>();
</script>

<template>
    <div class="flex w-full flex-col items-center text-center">
        <!-- Icon -->
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800">
            <Search class="size-7 text-slate-500" />
        </div>

        <!-- Title -->
        <h2 class="mt-4 text-xl font-medium text-slate-900 sm:text-2xl dark:text-white">Periksa status pinjamanmu</h2>

        <!-- Description -->
        <p class="mt-2 max-w-[340px] text-xs text-slate-500 sm:text-sm">
            Pastikan kamu tidak punya pinjaman yang belum selesai sebelum membuat dokumen.
        </p>

        <!-- Action -->
        <Button type="button" class="mt-6 w-full sm:w-auto" @click="$emit('check')"> Cek </Button>
    </div>
</template>
