<script setup lang="ts">
import { computed, type HTMLAttributes } from "vue";
import {
    SelectContent,
    SelectPortal,
    SelectViewport,
    type SelectContentEmits,
    type SelectContentProps,
    useForwardPropsEmits,
} from "reka-ui";
import { cn } from "@/lib/utils";

const props = defineProps<SelectContentProps & { class?: HTMLAttributes["class"] }>();
const emits = defineEmits<SelectContentEmits>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>

<template>
    <SelectPortal>
        <SelectContent
            v-bind="{ ...forwarded, ...$attrs }"
            :class="
                cn(
                    // Lebar kotak isi mengikuti kotak dropdown (trigger) dan tidak
                    // melebihi viewport; teks opsi panjang membungkus ke bawah.
                    'relative z-50 w-[var(--reka-select-trigger-width)] max-w-[calc(100vw-2rem)] overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900',
                    props.class,
                )
            "
            position="popper"
            side="bottom"
            :side-offset="4"
            :avoid-collisions="false"
            :collision-padding="8"
        >
            <SelectViewport
                class="max-h-[min(16rem,var(--reka-select-content-available-height))] overflow-y-auto p-1"
            >
                <slot />
            </SelectViewport>
        </SelectContent>
    </SelectPortal>
</template>
