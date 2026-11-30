<script setup lang="ts">
import { useBodyScrollLock } from '@/composables/useBodyScrollLock'
import { useSidebar } from '@/composables/useSidebar'

const {
    isMobileOpen,
    closeMobileSidebar,
} = useSidebar()

useBodyScrollLock(isMobileOpen)
</script>

<template>
    <div
        v-if="isMobileOpen"
        class="fixed inset-0 z-[45] bg-black/40 lg:hidden"
        @click="closeMobileSidebar"
    />
</template>
