<script setup lang="ts">
import { computed } from "vue";

const props = withDefaults(
    defineProps<{
        currentPage: number;
        totalPages: number;
        total?: number;
        perPage?: number;
    }>(),
    { total: undefined, perPage: undefined },
);

const emit = defineEmits<{
    (e: "update:currentPage", page: number): void;
}>();

const t = {
    showing: "Show",
    of: "to",
    previous: "Previous",
    next: "Next",
};

const from = computed(() =>
    props.total != null && props.perPage != null
        ? (props.currentPage - 1) * props.perPage + 1
        : 0,
);

const to = computed(() =>
    props.total != null && props.perPage != null
        ? Math.min(props.currentPage * props.perPage, props.total)
        : 0,
);

const showInfo = computed(() => props.total != null && props.perPage != null);

// Tampilkan maksimal 7 nomor halaman, dengan "..." kalau halamannya banyak
const visiblePages = computed(() => {
    const total = props.totalPages;
    const current = props.currentPage;
    const pages: (number | "...")[] = [];

    if (total <= 7) {
        for (let i = 1; i <= total; i++) pages.push(i);
        return pages;
    }

    pages.push(1);

    if (current > 3) pages.push("...");

    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);
    for (let i = start; i <= end; i++) pages.push(i);

    if (current < total - 2) pages.push("...");

    pages.push(total);

    return pages;
});

const goTo = (page: number) => emit("update:currentPage", page);
</script>

<template>
    <div
    v-if="totalPages > 1"
    class="flex flex-col items-center gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-4"
>
    <!-- Left: Showing info -->
    <p v-if="showInfo" class="text-sm text-gray-500 dark:text-gray-400">
        {{ t.showing }}
        <span class="font-semibold text-gray-700 dark:text-gray-300">{{
            from
        }}</span>
        -<span class="font-semibold text-gray-700 dark:text-gray-300">{{
            to
        }}</span>
        {{ t.of }}
        <span class="font-semibold text-gray-700 dark:text-gray-300">{{
            total
        }}</span>
    </p>

    <div v-else />

    <!-- Right: Page navigation -->
    <nav class="flex flex-wrap items-center justify-center -space-x-px">
        <!-- Previous -->
        <button
            type="button"
            :disabled="currentPage === 1"
            class="inline-flex h-9 items-center whitespace-nowrap rounded-l-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-500 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800"
            @click="goTo(currentPage - 1)"
        >
            {{ t.previous }}
        </button>

        <!-- Page numbers -->
        <template v-for="(page, idx) in visiblePages" :key="idx">
            <span
                v-if="page === '...'"
                class="inline-flex h-9 w-9 items-center justify-center border border-gray-200 bg-white text-sm text-gray-400 dark:border-gray-700 dark:bg-gray-900"
            >
                ...
            </span>
            <button
                v-else
                type="button"
                class="inline-flex h-9 w-9 items-center justify-center border text-sm font-medium transition"
                :class="
                    page === currentPage
                        ? 'border-brand-200 bg-brand-50 text-brand-600 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-400'
                        : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800'
                "
                :aria-current="page === currentPage ? 'page' : undefined"
                @click="goTo(page)"
            >
                {{ page }}
            </button>
        </template>

        <!-- Next -->
        <button
            type="button"
            :disabled="currentPage === totalPages"
            class="inline-flex h-9 items-center whitespace-nowrap rounded-r-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-500 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:hover:bg-gray-800"
            @click="goTo(currentPage + 1)"
        >
            {{ t.next }}
        </button>
    </nav>
</div>
</template>
