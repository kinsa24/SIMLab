<script setup lang="ts">
import type { Component } from "vue";

withDefaults(defineProps<{ as?: string | Component }>(), { as: "button" });
</script>

<template>
    <component
        :is="as"
        class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg bg-gradient-to-r from-white to-[#c3d8f7] px-4 py-2 text-xs font-medium text-[#17233f] transition hover:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 focus-visible:ring-offset-2 focus-visible:ring-offset-[#17233f]"
    >
        <slot />
    </component>
</template>
