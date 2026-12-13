<script setup lang="ts">
import Skeleton from "./Skeleton.vue";

type SkeletonColumn = string | { width?: string };

/**
 * Baris skeleton untuk `<tbody>` tabel yang sudah punya `<thead>` sendiri.
 * Padding, garis antar baris, dan zebra mengikuti style `tbody` pemanggil.
 */
const props = withDefaults(
    defineProps<{
        /** Jumlah kolom; boleh berisi objek dengan `width` agar lebar sel seimbang. */
        columns: SkeletonColumn[];
        rows?: number;
    }>(),
    {
        rows: 5,
    },
);

const colWidth = (col: SkeletonColumn): string | undefined =>
    typeof col === "string" ? undefined : col.width;

const barWidth = (index: number): string => {
    if (index === 0) return "w-3/4";
    if (index === props.columns.length - 1) return "w-1/2";
    return "w-2/3";
};
</script>

<template>
    <tr v-for="row in props.rows" :key="row" aria-hidden="true">
        <td
            v-for="(col, index) in props.columns"
            :key="index"
            class="!py-3"
            :style="colWidth(col) ? { width: colWidth(col) } : undefined"
        >
            <Skeleton class="h-3" :class="barWidth(index)" />
        </td>
    </tr>
</template>
