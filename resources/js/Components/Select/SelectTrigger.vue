<script setup lang="ts">
import { computed, type HTMLAttributes } from "vue";
import { SelectIcon, SelectTrigger, type SelectTriggerProps, useForwardProps } from "reka-ui";
import { ChevronDown } from "lucide-vue-next";
import { cn } from "@/lib/utils";

const props = defineProps<SelectTriggerProps & { class?: HTMLAttributes["class"] }>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
    <SelectTrigger
        v-bind="forwardedProps"
        :class="
            cn(
                'ui-input-field group flex min-h-10 w-full items-center justify-between gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none transition disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 lg:min-h-11',
                // Nilai terpilih boleh membungkus & tumbuh mengikuti teks (label panjang).
                '[&>span]:min-w-0 [&>span]:flex-1 [&>span]:whitespace-normal [&>span]:break-words [&>span]:text-left [&>span]:leading-snug',
                props.class,
            )
        "
    >
        <slot />
        <SelectIcon as-child>
            <ChevronDown
                class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200 group-data-[state=open]:rotate-180"
            />
        </SelectIcon>
    </SelectTrigger>
</template>
