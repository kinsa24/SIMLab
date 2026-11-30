<script setup lang="ts">
import { computed, ref } from "vue";

interface OpsiRating {
    value: number;
    label: string;
}

const props = withDefaults(
    defineProps<{
        options: OpsiRating[];
        name?: string;
        disabled?: boolean;
        label?: string;
    }>(),
    {
        name: "rating",
        disabled: false,
        label: "Tingkat kepuasan",
    },
);

const rating = defineModel<number | "">({ default: "" });

// Pratinjau saat kursor di atas bintang; kembali ke nilai terpilih saat keluar.
const hover = ref<number | null>(null);

const nilaiTampil = computed(() => hover.value ?? (rating.value === "" ? 0 : rating.value));

const labelTampil = computed(
    () => props.options.find((opt) => opt.value === nilaiTampil.value)?.label ?? "Pilih bintang untuk menilai",
);
</script>

<template>
    <div class="flex flex-col items-center">
        <div
            role="radiogroup"
            :aria-label="label"
            class="flex items-center justify-center gap-1"
            @mouseleave="hover = null"
        >
            <label
                v-for="opt in options"
                :key="opt.value"
                class="cursor-pointer rounded-md p-1 transition-transform hover:scale-110 focus-within:ring-2 focus-within:ring-primary"
                :class="disabled ? 'pointer-events-none opacity-50' : ''"
                @mouseenter="hover = opt.value"
            >
                <input
                    v-model="rating"
                    type="radio"
                    class="sr-only"
                    :name="name"
                    :value="opt.value"
                    :disabled="disabled"
                />
                <!-- Bintang gold saat terisi; garis redup saat kosong. -->
                <svg
                    class="size-9 transition-colors"
                    :class="opt.value <= nilaiTampil ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'"
                    :fill="opt.value <= nilaiTampil ? 'currentColor' : 'none'"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path
                        d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"
                    />
                </svg>
                <span class="sr-only">{{ opt.value }} dari 5 — {{ opt.label }}</span>
            </label>
        </div>

        <div class="mt-2 text-center" aria-live="polite">
            <p class="text-sm font-semibold text-foreground">{{ nilaiTampil || "—" }} / 5</p>
            <p class="mt-0.5 text-sm font-medium" :class="nilaiTampil ? 'text-foreground' : 'text-muted-foreground'">
                {{ labelTampil }}
            </p>
        </div>
    </div>
</template>