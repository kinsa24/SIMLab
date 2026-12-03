<script setup lang="ts">
import { computed } from "vue";

interface OpsiSkala {
    value: number;
    label: string;
}

const props = withDefaults(
    defineProps<{
        options: OpsiSkala[];
        name?: string;
        disabled?: boolean;
        label?: string;
    }>(),
    {
        name: "jawaban",
        disabled: false,
        label: "Tingkat kepuasan",
    },
);

const nilai = defineModel<number | "">({ default: "" });

/**
 * Tampil menurun: Sangat Puas (5) paling atas → Sangat Tidak Puas (1) di
 * bawah. Nilai yang dikirim tetap nilai aslinya.
 */
const opsiTampil = computed(() => [...props.options].sort((a, b) => b.value - a.value));
</script>

<template>
    <div role="radiogroup" :aria-label="label" class="flex flex-col gap-2">
        <label
            v-for="opt in opsiTampil"
            :key="opt.value"
            class="group flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2.5 text-sm font-medium transition-colors"
            :class="[
                nilai === opt.value ? 'border-primary bg-muted text-foreground' : 'border-border text-foreground hover:border-primary hover:bg-muted',
                disabled ? 'pointer-events-none opacity-50' : '',
            ]"
        >
            <input
                v-model="nilai"
                type="radio"
                class="sr-only"
                :name="name"
                :value="opt.value"
                :disabled="disabled"
            />
            <!-- Bulatan pilihan: terisi saat dipilih. -->
            <span
                class="flex size-4 shrink-0 items-center justify-center rounded-full border-2 transition-colors"
                :class="nilai === opt.value ? 'border-primary' : 'border-muted-foreground group-hover:border-primary'"
                aria-hidden="true"
            >
                <span v-if="nilai === opt.value" class="size-2 rounded-full bg-primary" />
            </span>
            <span class="min-w-0">{{ opt.label }}</span>
        </label>
    </div>
</template>