<script setup lang="ts">
import { computed } from "vue";
import { Check } from "lucide-vue-next";
import { usePerjalananStatus, type PerjalananInput } from "./composables/usePerjalananStatus";

const props = withDefaults(
    defineProps<{
        peminjaman: PerjalananInput;
        showTitle?: boolean;
    }>(),
    { showTitle: true },
);

const { gagal, langkah, idxSelesai, idxAktif } = usePerjalananStatus(() => props.peminjaman);

const selesai = (i: number) => i <= idxSelesai.value;
const aktif = (i: number) => i === idxAktif.value;

// Garis terisi sampai langkah terjauh yang sudah disentuh (aktif atau selesai).
const idxTerdepan = computed(() => (idxAktif.value >= 0 ? idxAktif.value : idxSelesai.value));

const circleClass = (i: number) => {
    if (selesai(i)) {
        return "border-emerald-600 bg-emerald-600 text-white dark:border-emerald-500 dark:bg-emerald-500";
    }

    // Langkah yang sedang berjalan: belum dicentang, diberi cincin penanda posisi.
    if (aktif(i)) {
        return "border-emerald-600 bg-card text-emerald-600 ring-4 ring-emerald-600/15 dark:border-emerald-500 dark:text-emerald-400 dark:ring-emerald-500/20";
    }

    return "border-border bg-card text-muted-foreground";
};

const lineClass = (i: number) =>
    i < idxTerdepan.value ? "bg-emerald-600 dark:bg-emerald-500" : "bg-border";

const labelClass = (i: number) => {
    if (aktif(i)) return "font-semibold text-foreground";
    if (selesai(i)) return "font-medium text-foreground";

    return "text-muted-foreground";
};
</script>

<template>
    <div v-if="!gagal" class="min-w-0 overflow-x-auto border-t border-border bg-muted/30 px-5 pb-4 pt-4">
        <p v-if="showTitle" class="text-sm font-semibold text-foreground">Progress</p>

        <ol class="flex w-full min-w-0" :class="showTitle ? 'mt-5' : 'mt-1'">
            <li v-for="(step, i) in langkah" :key="step" class="relative min-w-0 flex-1 text-center">
                <div class="flex justify-center">
                    <span
                        class="relative z-10 flex size-8 items-center justify-center rounded-full border transition-colors"
                        :class="circleClass(i)"
                        :aria-current="aktif(i) ? 'step' : undefined"
                    >
                        <Check v-if="selesai(i)" class="size-4" aria-hidden="true" />
                        <span v-else class="text-xs font-medium tabular-nums">{{ i + 1 }}</span>
                    </span>
                </div>

                <p class="mt-2.5 break-words text-xs leading-tight" :class="labelClass(i)">{{ step }}</p>

                <div
                    v-if="i < langkah.length - 1"
                    class="absolute -right-1/2 left-1/2 top-4 h-0.5 -translate-y-1/2 rounded-full"
                    :class="lineClass(i)"
                    aria-hidden="true"
                />
            </li>
        </ol>
    </div>
</template>
