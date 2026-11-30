import { ref, computed, watch, type Ref } from "vue";

export function filterBySearch<T>(
    items: T[],
    search: string,
    getValues: (item: T) => string[],
) {
    const keyword = search.trim().toLowerCase();
    if (!keyword) return items;

    return items.filter((item) =>
        getValues(item).some((value) => value.toLowerCase().includes(keyword)),
    );
}

export function usePagination<T>(items: Ref<T[]>, perPage = 10) {
    const currentPage = ref(1);

    const totalPages = computed(() =>
        Math.max(1, Math.ceil(items.value.length / perPage)),
    );

    const paginatedItems = computed(() => {
        const start = (currentPage.value - 1) * perPage;
        return items.value.slice(start, start + perPage);
    });

    watch(items, () => {
        currentPage.value = 1;
    });

    const goToPage = (page: number) => {
        if (page < 1 || page > totalPages.value) return;
        currentPage.value = page;
    };

    return {
        currentPage,
        totalPages,
        paginatedItems,
        perPage,
        goToPage,
    };
}
