<script setup lang="ts">
import type { HTMLAttributes } from "vue";
import { cn } from "@/lib/utils";

/**
 * Blok dasar skeleton: kotak abu-abu dengan kilau bergerak.
 *
 * Ukuran & bentuk diatur lewat `class` (mis. "h-4 w-32 rounded-full").
 * Di dalam grup skeleton cukup `aria-hidden`; beri `label` hanya bila blok
 * ini berdiri sendiri dan perlu diumumkan pembaca layar.
 */
const props = withDefaults(
    defineProps<{
        class?: HTMLAttributes["class"];
        /** Label aksesibel; hanya untuk skeleton tunggal. */
        label?: string;
    }>(),
    {
        label: undefined,
    },
);
</script>

<template>
    <div
        :class="cn('skeleton-shimmer rounded-md', props.class)"
        :role="props.label ? 'status' : undefined"
        :aria-label="props.label"
        :aria-hidden="props.label ? undefined : 'true'"
    />
</template>
