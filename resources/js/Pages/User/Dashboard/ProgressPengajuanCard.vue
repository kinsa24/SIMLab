<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { ArrowRight } from "lucide-vue-next";
import PerjalananStatus from "@/Pages/User/RiwayatPinjaman/PerjalananStatus.vue";
import { useProgressPengajuan } from "./composables/useProgressPengajuan";
import { useUserRoute } from "@/composables/useUserRoute";
import type { PengajuanDashboard } from "@/types/models";

const props = defineProps<{ pengajuan: PengajuanDashboard }>();
const to = useUserRoute();

const { judul, sub, judulIcon } = useProgressPengajuan(() => props.pengajuan);

// Hanya field yang dibutuhkan stepper, supaya tipenya cocok dengan PerjalananStatus.
const progress = computed(() => ({
    status: props.pengajuan.status,
    jumlah_item: props.pengajuan.jumlah_barang,
}));

const iconClass = computed(() => {
    switch (props.pengajuan.status) {
        case "ditolak":
            return "bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400";
        case "selesai":
            return "bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400";
        default:
            return "bg-muted text-muted-foreground";
    }
});
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-border bg-card">
        <div class="flex items-start gap-3.5 px-5 py-4">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg" :class="iconClass">
                <component :is="judulIcon" class="size-4.5" aria-hidden="true" />
            </span>

            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-foreground">{{ judul }}</p>
                <p class="mt-0.5 text-xs text-muted-foreground">{{ sub }}</p>
            </div>

            <Link
                :href="to('riwayat.show', pengajuan.id)"
                class="group inline-flex shrink-0 items-center gap-1 rounded-md border border-input px-2.5 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-muted"
            >
                Lihat detail
                <ArrowRight class="size-3.5 text-muted-foreground transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
            </Link>
        </div>

        <PerjalananStatus :peminjaman="progress" :show-title="false" />
    </div>
</template>
