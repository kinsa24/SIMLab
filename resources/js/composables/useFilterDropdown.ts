import { ref, onMounted, onUnmounted, type Ref } from "vue";

/**
 * Logika dropdown FilterDropdown: buka/tutup, pilih opsi, dan
 * tutup saat klik di luar. Dipakai komponen FilterDropdown.
 * `menuRef` opsional karena menu di-Teleport ke body (di luar dropdownRef).
 */
export function useFilterDropdown(
    onSelect: (value: number | string) => void,
    menuRef?: Ref<HTMLElement | null>,
) {
    const dropdownOpen = ref(false);
    const dropdownRef = ref<HTMLElement | null>(null);

    function toggleDropdown() {
        dropdownOpen.value = !dropdownOpen.value;
    }

    function selectOption(value: number | string) {
        onSelect(value);
        dropdownOpen.value = false;
    }

    function handleClickOutside(event: MouseEvent) {
        const target = event.target as Node;

        if (dropdownRef.value?.contains(target) || menuRef?.value?.contains(target)) {
            return;
        }

        dropdownOpen.value = false;
    }

    onMounted(() => {
        document.addEventListener("click", handleClickOutside);
    });

    onUnmounted(() => {
        document.removeEventListener("click", handleClickOutside);
    });

    return { dropdownOpen, dropdownRef, toggleDropdown, selectOption };
}
