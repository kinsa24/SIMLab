<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { useSidebar } from "@/composables/useSidebar";
import SidebarLogo from "./SidebarLogo.vue";
import SidebarGroup from "./SidebarGroup.vue";
import { menuGroups } from "@/config/Navigation/menuAdmin.js";
import type { MenuGroup } from "@/config/Navigation/menuAdmin.js";

const props = defineProps<{
    menuGroups?: MenuGroup[];
    largeIcons?: boolean;
    spaciousItems?: boolean;
}>();

const { sidebarOpen, isMobileOpen, closeMobileSidebar } = useSidebar();

const isDesktop = ref(false);

const updateViewport = () => {
    isDesktop.value = window.innerWidth >= 1024;

    if (isDesktop.value) {
        isMobileOpen.value = false;
    }
};

onMounted(() => {
    updateViewport();
    window.addEventListener("resize", updateViewport);
});

onUnmounted(() => {
    window.removeEventListener("resize", updateViewport);
});

const activeMenuGroups = computed(() => props.menuGroups ?? menuGroups);
</script>

<template>
    <aside
        :class="[
            'sidebar fixed left-0 top-0 z-50 flex h-dvh w-64 flex-col overflow-hidden rounded-br-2xl rounded-tr-2xl bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] font-sans transition-transform duration-300 ease-in-out',
            isMobileOpen ? 'translate-x-0' : '-translate-x-full',
            sidebarOpen ? 'lg:translate-x-0' : 'lg:-translate-x-full',
        ]"
    >
        <div class="relative z-10 flex shrink-0 items-center justify-between">
            <SidebarLogo />

            <button
                v-if="isMobileOpen && !isDesktop"
                type="button"
                @click="closeMobileSidebar"
                class="mr-3 flex h-9 w-9 items-center justify-center rounded-lg text-[#F1F5F9] transition hover:bg-white/10 lg:hidden"
                aria-label="Tutup sidebar"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <path d="M6 6L18 18M18 6L6 18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <nav class="relative z-10 min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pt-8 pb-2 sidebar-scrollbar">
            <SidebarGroup
                v-for="(group, index) in activeMenuGroups"
                :key="group.title || index"
                :group="group"
                :large-icons="props.largeIcons"
                :spacious-items="props.spaciousItems"
                @navigate="closeMobileSidebar"
            />
        </nav>

        <div v-if="$slots.footer" class="relative z-10 shrink-0 px-4 pt-2 pb-3">
            <slot name="footer" />
        </div>
    </aside>
</template>

<style scoped>
.sidebar::after {
    content: "";
    position: absolute;
    inset: 0;
    pointer-events: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='200'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
    opacity: 0.1;
    mix-blend-mode: overlay;
}
</style>
