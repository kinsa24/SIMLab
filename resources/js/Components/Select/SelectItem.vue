<script setup lang="ts">
import { computed, type HTMLAttributes } from "vue";
import { SelectItem, SelectItemIndicator, SelectItemText, type SelectItemProps, useForwardProps } from "reka-ui";
import { Check } from "lucide-vue-next";
import { cn } from "@/lib/utils";

const props = defineProps<SelectItemProps & { class?: HTMLAttributes["class"] }>();

const delegatedProps = computed(() => {
    const { class: _, ...delegated } = props;
    return delegated;
});

const forwardedProps = useForwardProps(delegatedProps);
</script>

<template>
    <SelectItem
        v-bind="forwardedProps"
        :class="
            cn(
                'relative flex w-full cursor-pointer select-none items-center justify-between gap-2 whitespace-normal rounded-md px-3 py-2 text-sm text-gray-800 outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50 data-[highlighted]:bg-gray-100 dark:text-white/90 dark:data-[highlighted]:bg-gray-800',
                // Label opsi panjang membungkus, bukan meluber keluar menu.
                '[&>span:first-child]:min-w-0 [&>span:first-child]:break-words',
                props.class,
            )
        "
    >
        <SelectItemText>
            <slot />
        </SelectItemText>
        <SelectItemIndicator>
            <Check class="h-4 w-4 text-blue-600" />
        </SelectItemIndicator>
    </SelectItem>
</template>
