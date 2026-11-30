import { nextTick, onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";

export function useHorizontalScroll(
    scrollEl: Ref<HTMLElement | null>,
    enabled: () => boolean = () => true,
) {
    const canScroll = ref(false);
    const thumbWidth = ref(100); // persen
    const thumbLeft = ref(0); // persen

    function updateScroll() {
        const el = scrollEl.value;

        if (!el || !enabled()) {
            canScroll.value = false;
            return;
        }

        const { scrollWidth, clientWidth, scrollLeft } = el;
        const maxScroll = scrollWidth - clientWidth;

        if (maxScroll <= 1) {
            canScroll.value = false;
            return;
        }

        const width = Math.max((clientWidth / scrollWidth) * 100, 10);
        canScroll.value = true;
        thumbWidth.value = width;
        thumbLeft.value = (scrollLeft / maxScroll) * (100 - width);
    }

    let observer: ResizeObserver | null = null;

    function observe() {
        observer?.disconnect();
        observer = null;

        updateScroll();

        if (typeof ResizeObserver === "undefined" || !scrollEl.value) {
            return;
        }

        observer = new ResizeObserver(updateScroll);
        observer.observe(scrollEl.value);

        const table = scrollEl.value.firstElementChild;
        if (table) {
            observer.observe(table);
        }
    }

    onMounted(observe);
    watch(scrollEl, observe);
    onBeforeUnmount(() => observer?.disconnect());

    const refresh = () => nextTick(updateScroll);

    return { canScroll, thumbWidth, thumbLeft, updateScroll, refresh };
}
