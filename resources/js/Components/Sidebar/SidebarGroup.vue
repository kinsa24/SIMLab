<!-- SidebarGroup.vue -->
<script setup lang="ts">
import { computed } from "vue";
import SidebarItem from "./SidebarItem.vue";
import type { MenuGroup } from "../../config/Navigation/menuAdmin.js";

const props = defineProps<{
    group: MenuGroup;
    largeIcons?: boolean;
    spaciousItems?: boolean;
    isLast?: boolean;
}>();

const emit = defineEmits<{
    (e: "navigate"): void;
}>();

const hasTitle = computed(
    () => !!props.group.title && props.group.title.trim().length > 0,
);
</script>

<template>
    <!-- Jarak antar grup: paling besar (24px) -->
    <div :class="isLast ? '' : 'mb-6'">
        <!-- Judul grup: kecil, redup, tracking lebar; jarak ke sub menu 8px -->
        <p
            v-if="hasTitle"
            class="mb-2 px-3 text-left text-[11px] font-semibold uppercase leading-none tracking-[0.1em] text-[#F1F5F9]/50"
        >
            {{ group.title }}
        </p>

        <!-- Jarak antar item: paling kecil -->
        <div :class="spaciousItems ? 'space-y-2' : 'space-y-1'">
            <SidebarItem
                v-for="item in group.items"
                :key="item.label"
                :item="item"
                :large-icons="props.largeIcons"
                @navigate="emit('navigate')"
            />
        </div>
    </div>
</template>
