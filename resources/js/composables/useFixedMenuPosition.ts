import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import type { Ref } from "vue";

/**
 * Posisi menu melayang (fixed) yang di-Teleport ke body supaya tidak
 * terpotong container ber-overflow. Dipakai FilterDropdown.
 */
export function useFixedMenuPosition(
    triggerHost: Ref<HTMLElement | null>,
    menuRef: Ref<HTMLElement | null>,
    isOpen: Ref<boolean>,
) {
    const menuStyle = ref<Record<string, string>>({});

    function update() {
        const trigger = triggerHost.value?.querySelector("button");
        if (!trigger) return;

        const rect = trigger.getBoundingClientRect();
        const gap = 8;
        const menuWidth = menuRef.value?.offsetWidth ?? rect.width;
        const menuHeight = menuRef.value?.offsetHeight ?? 0;
        const maxLeft = window.innerWidth - menuWidth - gap;
        const left = Math.min(Math.max(rect.left, gap), Math.max(maxLeft, gap));

        let top = rect.bottom + gap;
        if (
            menuHeight &&
            top + menuHeight > window.innerHeight - gap &&
            rect.top - gap - menuHeight >= gap
        ) {
            top = rect.top - gap - menuHeight;
        }

        menuStyle.value = {
            top: `${top}px`,
            left: `${left}px`,
            minWidth: `${rect.width}px`,
        };
    }

    /** Panggil setelah status buka berubah menjadi true. */
    function positionAfterOpen() {
        nextTick(update);
    }

    function handleReposition() {
        if (isOpen.value) update();
    }

    onMounted(() => {
        window.addEventListener("resize", handleReposition);
        window.addEventListener("scroll", handleReposition, true);
    });

    onBeforeUnmount(() => {
        window.removeEventListener("resize", handleReposition);
        window.removeEventListener("scroll", handleReposition, true);
    });

    return { menuStyle, positionAfterOpen };
}
