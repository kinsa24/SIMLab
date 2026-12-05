<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import { useSidebar } from "@/composables/useSidebar";
import { useUserRoute } from "@/composables/useUserRoute";
import SmartLink from "@/Components/Link/SmartLink.vue";
import UserMenu from "./UserMenu.vue";

const { sidebarOpen, isMobileOpen, toggleSidebar, toggleMobileSidebar } = useSidebar();

const isDesktop = ref(false);

const updateViewport = () => {
    isDesktop.value = window.innerWidth >= 1024;
};

onMounted(() => {
    updateViewport();
    window.addEventListener("resize", updateViewport);
});

onUnmounted(() => {
    window.removeEventListener("resize", updateViewport);
});

const showCloseIcon = computed(() => isDesktop.value && sidebarOpen.value);

const ariaLabel = computed(() => (showCloseIcon.value ? "Close sidebar" : "Open sidebar"));

const page = usePage();
const to = useUserRoute();
const isFaqActive = computed(
    () => page.url.split("?")[0].replace(/\/$/, "") === to("faq"),
);
const showFaq = computed(() => {
    const user = (page.props.auth as { user?: { role?: string } } | undefined)?.user;
    // FAQ publik hanya untuk area user. Laboran punya menu "Kelola FAQ"
    // sendiri di sidebar, dan `to('faq')` selalu mengarah ke area mahasiswa.
    return user?.role === "mahasiswa" || user?.role === "dosen";
});

const handleToggle = () => {
    if (isDesktop.value) {
        toggleSidebar();
    } else {
        toggleMobileSidebar();
    }
};
</script>

<template>
    <header
        class="sticky top-0 z-40 w-full border-b border-slate-300/60 bg-white dark:border-slate-700 dark:bg-slate-900"
    >
        <div class="flex min-h-[72px] items-center justify-between px-4 md:px-6">
            <!-- Left -->
            <button
                type="button"
                @click="handleToggle"
                class="flex h-10 w-10 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 lg:h-11 lg:w-11"
                :aria-label="ariaLabel"
            >
                <svg v-if="showCloseIcon" width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <path d="M6 6L18 18M18 6L6 18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>

                <svg v-else width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M3 5H17M3 10H17M3 15H17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
            </button>

            <!-- Right -->
            <div class="flex items-center gap-3">
                <SmartLink
                    v-if="showFaq"
                    :href="to('faq')"
                    :class="[
                        'flex h-10 items-center justify-center px-4 text-sm font-medium transition lg:h-11',
                        isFaqActive
                            ? 'rounded-full bg-blue-200 text-blue-700 dark:bg-blue-500/25 dark:text-blue-400'
                            : 'rounded-full text-gray-500 hover:bg-blue-100/60 hover:text-blue-700 dark:text-gray-400 dark:hover:bg-blue-500/15 dark:hover:text-blue-400',
                    ]"
                >
                    FAQ
                </SmartLink>
                <UserMenu />
            </div>
        </div>
    </header>
</template>
