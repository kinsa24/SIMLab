<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch, type ComponentPublicInstance } from "vue";
import { ListFilter, X } from "lucide-vue-next";
import { useBodyScrollLock } from "@/composables/useBodyScrollLock";
import type { FilterGroup } from "@/types/models.d.ts";

type ScrollIndicator = {
    canScroll: boolean;
    thumbHeight: number;
    thumbTop: number;
};

const props = defineProps<{
    groups: FilterGroup[];
    modelValue: Record<string, number[]>;
}>();

defineOptions({ inheritAttrs: false });

const emit = defineEmits<{
    (e: "update:modelValue", value: Record<string, number[]>): void;
}>();

const open = ref(false);

useBodyScrollLock(open);

const filterBody = ref<HTMLElement | null>(null);
const canScroll = ref(false);
const thumbHeight = ref(0);
const thumbTop = ref(0);
const groupScrollEls = new Map<string, HTMLElement>();
const groupScrollState = reactive<Record<string, ScrollIndicator>>({});
const groupResizeObservers = new Map<string, ResizeObserver>();
let bodyResizeObserver: ResizeObserver | null = null;

function measureScroll(element: HTMLElement, inset: number): ScrollIndicator {
    const maxScroll = element.scrollHeight - element.clientHeight;

    if (maxScroll <= 1) {
        return { canScroll: false, thumbHeight: 0, thumbTop: 0 };
    }

    const trackHeight = Math.max(0, element.clientHeight - inset);
    const height = Math.min(trackHeight, Math.max(32, (element.clientHeight / element.scrollHeight) * trackHeight));

    return {
        canScroll: true,
        thumbHeight: height,
        thumbTop: (element.scrollTop / maxScroll) * (trackHeight - height),
    };
}

function updateScrollThumb() {
    const element = filterBody.value;

    if (!element?.isConnected) return;

    const state = measureScroll(element, 24);
    canScroll.value = state.canScroll;
    thumbHeight.value = state.thumbHeight;
    thumbTop.value = state.thumbTop;
}

function setGroupScrollEl(key: string, element: Element | ComponentPublicInstance | null) {
    if (element instanceof HTMLElement) {
        groupScrollEls.set(key, element);
    } else {
        groupScrollEls.delete(key);
    }
}

function updateGroupScroll(key: string) {
    const element = groupScrollEls.get(key);

    if (!element?.isConnected) return;

    groupScrollState[key] = measureScroll(element, 16);
}

function setupScrollIndicators() {
    updateScrollThumb();
    for (const key of groupScrollEls.keys()) updateGroupScroll(key);

    bodyResizeObserver?.disconnect();
    bodyResizeObserver = null;
    groupResizeObservers.forEach((observer) => observer.disconnect());
    groupResizeObservers.clear();

    if (typeof ResizeObserver === "undefined") return;

    if (filterBody.value) {
        bodyResizeObserver = new ResizeObserver(updateScrollThumb);
        bodyResizeObserver.observe(filterBody.value);
    }

    for (const [key, element] of groupScrollEls) {
        const observer = new ResizeObserver(() => updateGroupScroll(key));
        observer.observe(element);
        groupResizeObservers.set(key, observer);
    }
}

function disconnectScrollIndicators() {
    bodyResizeObserver?.disconnect();
    bodyResizeObserver = null;
    groupResizeObservers.forEach((observer) => observer.disconnect());
    groupResizeObservers.clear();
}

// Pilihan sementara — hanya dipakai setelah klik "Terapkan".
const draft = reactive<Record<string, number[]>>({});

function syncDraft() {
    for (const group of props.groups) {
        draft[group.key] = [...(props.modelValue[group.key] ?? [])];
    }
}

watch(open, async (visible) => {
    if (!visible) {
        disconnectScrollIndicators();
        return;
    }

    syncDraft();
    await nextTick();
    setupScrollIndicators();
});

const totalActive = computed(() =>
    Object.values(props.modelValue).reduce((total, list) => total + list.length, 0),
);

const draftCount = computed(() =>
    Object.values(draft).reduce((total, list) => total + list.length, 0),
);

function resetAll() {
    for (const group of props.groups) {
        draft[group.key] = [];
    }
}

function apply() {
    const result: Record<string, number[]> = {};
    for (const group of props.groups) {
        result[group.key] = [...(draft[group.key] ?? [])];
    }
    emit("update:modelValue", result);
    open.value = false;
}

function close() {
    open.value = false;
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === "Escape" && open.value) close();
}

onMounted(() => window.addEventListener("keydown", onKeydown));
onUnmounted(() => {
    window.removeEventListener("keydown", onKeydown);
    disconnectScrollIndicators();
});
</script>

<template>
    <button
        type="button"
        v-bind="$attrs"
        aria-label="Filter"
        aria-haspopup="dialog"
        :aria-expanded="open"
        class="relative inline-flex h-11 shrink-0 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 text-sm text-gray-600 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-[#059669]/40 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
        :class="{ 'border-[#059669] text-[#059669]': totalActive > 0 }"
        @click="open = true"
    >
        <ListFilter class="size-4 shrink-0" />
        <span class="hidden sm:inline">Filter</span>
        <span
            v-if="totalActive > 0"
            class="flex h-5 min-w-5 items-center justify-center rounded-full bg-[#059669] px-1 text-[10px] font-semibold text-white"
        >
            {{ totalActive }}
        </span>
    </button>

    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="close"
        >
            <div
                class="flex max-h-[90vh] w-full max-w-3xl flex-col rounded-xl bg-white shadow-xl dark:border dark:border-gray-700 dark:bg-gray-900"
                role="dialog"
                aria-modal="true"
                aria-label="Filter Data"
            >
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h3 class="text-base font-semibold text-gray-900 sm:text-lg dark:text-white/90">Filter Data</h3>
                    <button
                        type="button"
                        aria-label="Tutup"
                        class="rounded-md p-1 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200"
                        @click="close"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Isi filter -->
                <div class="relative flex min-h-0 flex-1">
                    <div
                        ref="filterBody"
                        class="custom-scrollbar mobile-scrollbar grid w-full gap-6 overflow-y-auto overscroll-contain px-6 py-5"
                        :class="groups.length >= 3 ? 'md:grid-cols-3' : 'md:grid-cols-2'"
                        @scroll.passive="updateScrollThumb"
                    >
                        <slot name="extra" />

                        <div v-for="group in groups" :key="group.key" class="min-w-0">
                            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                {{ group.title }}
                            </p>

                            <div class="relative">
                                <div
                                    :ref="(element) => setGroupScrollEl(group.key, element)"
                                    class="custom-scrollbar mobile-scrollbar max-h-64 space-y-1 overflow-y-auto overscroll-contain pr-3 md:pr-1"
                                    @scroll.passive="updateGroupScroll(group.key)"
                                >
                                    <label
                                        v-for="option in group.options"
                                        :key="option.id"
                                        class="flex cursor-pointer items-center justify-between gap-2 rounded-md px-2 py-1.5 text-sm text-gray-700 transition hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5"
                                    >
                                        <span class="flex min-w-0 items-center gap-2">
                                            <input
                                                v-model="draft[group.key]"
                                                type="checkbox"
                                                :value="option.id"
                                                class="size-4 shrink-0 rounded border-gray-300 text-[#059669] focus:ring-[#059669]/40 dark:border-gray-600 dark:bg-gray-800"
                                            />
                                            <span class="min-w-0 truncate">{{ option.label }}</span>
                                        </span>
                                        <span
                                            v-if="option.count !== undefined"
                                            class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-400"
                                        >
                                            {{ option.count }}
                                        </span>
                                    </label>
                                </div>

                                <div
                                    v-show="groupScrollState[group.key]?.canScroll"
                                    class="pointer-events-none absolute inset-y-2 right-0.5 w-1.5 rounded-full bg-gray-100 dark:bg-gray-800 md:hidden"
                                    aria-hidden="true"
                                >
                                    <div
                                        class="absolute left-0 top-0 w-full rounded-full bg-gray-400 dark:bg-gray-500"
                                        :style="{
                                            height: `${groupScrollState[group.key]?.thumbHeight ?? 0}px`,
                                            transform: `translateY(${groupScrollState[group.key]?.thumbTop ?? 0}px)`,
                                        }"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        v-show="canScroll"
                        class="pointer-events-none absolute inset-y-3 right-1 w-1.5 rounded-full bg-gray-100 dark:bg-gray-800 md:hidden"
                        aria-hidden="true"
                    >
                        <div
                            class="absolute left-0 top-0 w-full rounded-full bg-gray-400 dark:bg-gray-500"
                            :style="{ height: `${thumbHeight}px`, transform: `translateY(${thumbTop}px)` }"
                        />
                    </div>
                </div>

                <!-- Footer -->
                <div
                    class="flex items-center justify-end gap-3 border-t border-gray-100 px-6 py-4 dark:border-gray-800"
                >
                    <div class="flex gap-2">
                        <button
                            type="button"
                            class="rounded-md px-4 py-2 text-sm text-gray-600 transition hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40 dark:text-gray-300 dark:hover:bg-gray-800"
                            :disabled="draftCount === 0"
                            @click="resetAll"
                        >
                            Reset semua
                        </button>
                        <button
                            type="button"
                            class="rounded-md !bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2 font-medium !text-white transition hover:opacity-90"
                            @click="apply"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
