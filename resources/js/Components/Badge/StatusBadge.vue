<script setup lang="ts">
import { computed } from "vue";
import { statusColors, peminjamanStatusLabels, itemStatusLabel, itemStatusColor } from "@/composables/usePeminjaman";

const props = withDefaults(
    defineProps<{
        status: string;
        /** "header" = status pengajuan; "item" = status detail barang */
        variant?: "header" | "item";
        /** Header context untuk badge item (mis. ditolak) */
        headerStatus?: string;
        /** Override label (mis. label khusus mahasiswa) */
        label?: string;
        /**
         * Kondisi "Terlambat" (dihitung pemanggil via isTerlambat):
         * menggantikan badge status dipinjam — label/warna/ikon merah.
         * Hanya berlaku variant header.
         */
        terlambat?: boolean;
        /** Tampilkan titik berwarna di kiri label (mengikuti warna teks badge) */
        dot?: boolean;
    }>(),
    {
        variant: "header",
        headerStatus: undefined,
        label: undefined,
        terlambat: false,
        dot: false,
    },
);

const FALLBACK = "bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400";

/** Status efektif: kondisi terlambat menggantikan status dipinjam. */
const effectiveStatus = computed(() => (props.terlambat ? "terlambat" : props.status));

const text = computed(() => {
    if (props.label) {
        return props.label;
    }

    return props.variant === "item"
        ? itemStatusLabel(props.status, props.headerStatus ?? "")
        : (peminjamanStatusLabels[effectiveStatus.value] ?? props.status);
});

const color = computed(() => {
    return props.variant === "item"
        ? itemStatusColor(props.status, props.headerStatus ?? "") || FALLBACK
        : (statusColors[effectiveStatus.value] ?? FALLBACK);
});
</script>

<template>
    <span class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs" :class="color">
        <span v-if="dot" class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
        {{ text }}
    </span>
</template>
