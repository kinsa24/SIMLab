<script setup lang="ts">
import type { HTMLAttributes } from "vue";
import { LoaderIcon } from "lucide-vue-next";
import { cn } from "@/lib/utils";

const props = withDefaults(
    defineProps<{
        size?: "sm" | "md" | "lg";
        class?: HTMLAttributes["class"];
    }>(),
    {
        size: "md",
    },
);

const sizeMap = {
    sm: "size-5",
    md: "size-6",
    lg: "size-7",
};
</script>

<template>
    <LoaderIcon
        role="status"
        aria-label="Loading"
        :class="cn('animate-spin', sizeMap[props.size], props.class)"
    />
</template>
