<script setup lang="ts">
import { FileBadge, QrCode } from "lucide-vue-next";
import { Button } from "@/Components/ui/button";
import type { SuratBebasLab } from "@/types/models";
import { formatTanggal } from "@/utils/date";

defineProps<{
    surat: SuratBebasLab;
}>();

defineEmits<{
    (e: "buka"): void;
}>();
</script>

<template>
    <div class="border-t border-slate-100 pt-6 dark:border-slate-800">
        <p class="text-xs font-medium text-slate-400">Riwayat surat</p>

        <div class="mt-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800"
                >
                    <FileBadge class="h-5 w-5 text-slate-500" />
                </div>
                <div>
                    <p
                        class="text-xs sm:text-sm font-medium text-slate-900 dark:text-white"
                    >
                        Surat keterangan bebas laboratorium
                    </p>
                    <p class="text-xs text-slate-400">
                        Terbit {{ formatTanggal(surat.tanggal_terbit) }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <span
                    class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400"
                >
                    Valid
                </span>
                <Button
                    type="button"
                    variant="text"
                    class="h-auto p-0 text-xs"
                    @click="$emit('buka')"
                >
                    Lihat Surat
                </Button>
            </div>
        </div>

        <p
            class="mt-4 flex items-center justify-center gap-1.5 text-xs text-slate-400"
        >
            <QrCode class="h-3.5 w-3.5" />
            Dokumen memakai tanda tangan digital. Scan QR di surat untuk
            memverifikasi.
        </p>
    </div>
</template>
