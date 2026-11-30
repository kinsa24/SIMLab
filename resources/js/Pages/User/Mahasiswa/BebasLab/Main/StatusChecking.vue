<script setup lang="ts">
import Loading from "@/Components/Loading/Loading.vue";
import { Button } from "@/Components/ui/button";

defineEmits<{
    (e: "cancel"): void;
}>();
</script>

<template>
    <div class="flex flex-col items-center text-center">
        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800">
            <Loading />
        </div>

        <h2 class="mt-4 text-xl font-medium text-slate-900 sm:text-2xl dark:text-white">Memeriksa…</h2>

        <p class="mt-2 max-w-[340px] text-xs text-slate-500 sm:text-sm">Mohon tunggu sementara kami memproses permintaan Anda. Jangan refresh halaman.</p>

        <Button variant="cancel" class="mt-6" @click="$emit('cancel')"> Batal </Button>
    </div>
</template>
