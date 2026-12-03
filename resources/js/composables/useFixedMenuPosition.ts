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

        // Utamakan rata kiri dengan tombol. Bila menu melebar sampai melewati
        // tepi kanan layar, geser ke kiri agar tepi kanan menu sejajar dengan
        // tepi kanan tombol — posisi tetap di bawah tombol, hanya tidak keluar layar.
        const mepetKanan = rect.left + menuWidth > window.innerWidth - gap;
        const leftAwal = mepetKanan ? rect.right - menuWidth : rect.left;
        const maxLeft = window.innerWidth - menuWidth - gap;
        const left = Math.min(Math.max(leftAwal, gap), Math.max(maxLeft, gap));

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
