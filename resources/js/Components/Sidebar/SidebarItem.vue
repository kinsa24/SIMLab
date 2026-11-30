<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import SmartLink from "../Link/SmartLink.vue";
import { icons } from "../Icons";
import type { MenuItem } from "../../config/Navigation/menuAdmin";

const props = defineProps<{
    item: MenuItem;
    largeIcons?: boolean;
}>();

const emit = defineEmits<{
    (e: "navigate"): void;
}>();

const page = usePage();
const currentPath = computed(() => page.url.split("?")[0]);

const hasChildren = computed(() => !!props.item.children?.length);
const iconComponent = computed(() => (props.item.icon ? icons[props.item.icon] : null));

const isSelfActive = computed(() => {
    if (hasChildren.value || !props.item.href) return false;

    // Item tanpa submenu tapi punya halaman turunan (mis. Informasi Publik)
    // tetap aktif saat salah satu tab/halaman turunannya dibuka.
    return currentPath.value === props.item.href
        || currentPath.value.startsWith(`${props.item.href}/`);
});

const isChildActive = computed(() => props.item.children?.some((child) => child.href === currentPath.value) ?? false);

/**
 * Angka badge dari shared prop `menuBadges` (mis. jumlah request barang
 * menunggu). 0 atau kosong = tidak ada badge.
 */
const badgeCount = computed(() => {
    if (!props.item.badgeKey) return 0;

    const badges = page.props.menuBadges as Record<string, number | null> | undefined;
    const value = badges?.[props.item.badgeKey];

    return typeof value === "number" && value > 0 ? value : 0;
});

// Dropdown otomatis terbuka saat salah satu anaknya aktif.
const isOpen = ref(isChildActive.value);
watch(isChildActive, (active) => {
    if (active) isOpen.value = true;
});
</script>

<template>
    <div class="relative">
        <!-- Link biasa (tanpa children) -->
        <SmartLink
            v-if="!hasChildren"
            :href="item.href!"
            @click="emit('navigate')"
            :class="[
                'flex items-center gap-2.5 rounded-lg px-3 py-1.5 text-xs font-medium transition-colors',
                isSelfActive ? 'bg-[#2C4768] text-white' : 'text-[#F1F5F9] hover:bg-white/10',
            ]"
        >
            <component
                :is="iconComponent"
                v-if="iconComponent"
                :class="largeIcons ? 'h-6 w-6 shrink-0' : 'h-4 w-4 shrink-0'"
            />

            <span class="inline-block overflow-hidden whitespace-nowrap">
                {{ item.label }}
            </span>
        </SmartLink>

        <!-- Badge angka di kanan item (mis. jumlah request menunggu) -->
        <span
            v-if="!hasChildren && badgeCount > 0"
            class="pointer-events-none absolute right-3 top-1/2 inline-flex min-w-5 -translate-y-1/2 items-center justify-center rounded-full bg-[#F1F5F9] px-1.5 text-[10px] font-semibold leading-5 text-[#1E314E]"
            aria-hidden="true"
        >
            {{ badgeCount }}
        </span>

        <!-- Dropdown (punya children) -->
        <button
            v-if="hasChildren"
            type="button"
            @click="isOpen = !isOpen"
            :class="[
                'flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-medium transition-colors',
                isChildActive ? 'bg-[#2C4768] text-white' : 'text-[#F1F5F9] hover:bg-white/10',
            ]"
        >
            <div class="flex items-center gap-2.5">
                <component
                    :is="iconComponent"
                    v-if="iconComponent"
                    :class="largeIcons ? 'h-6 w-6 shrink-0' : 'h-4 w-4 shrink-0'"
                />

                <span class="inline-block overflow-hidden whitespace-nowrap">
                    {{ item.label }}
                </span>
            </div>

            <svg
                class="h-4 w-4 shrink-0 transition-transform duration-300 ease-in-out"
                :class="isOpen ? 'rotate-180' : ''"
                viewBox="0 0 24 24"
                fill="none"
            >
                <path d="M6 9L12 15L18 9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>

        <!-- Anak dropdown -->
        <div
            v-if="hasChildren"
            class="grid transition-[grid-template-rows] duration-300 ease-in-out"
            :class="isOpen ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
        >
            <div class="min-h-0 overflow-hidden">
                <div class="mt-0.5 space-y-0.5 pl-10">
                    <SmartLink
                        v-for="child in item.children"
                        :key="child.href"
                        :href="child.href"
                        @click="emit('navigate')"
                        :class="[
                            'block rounded-lg px-3 py-1.5 text-xs transition-colors',
                            child.href === currentPath ? 'bg-[#2C4768] font-medium text-white' : 'text-[#F1F5F9] hover:bg-white/10',
                        ]"
                    >
                        {{ child.label }}
                    </SmartLink>
                </div>
            </div>
        </div>
    </div>
</template>
