import { ref } from "vue";

const sidebarOpen = ref(true);
const isMobileOpen = ref(false);

export function useSidebar() {
    const toggleSidebar = () => {
        sidebarOpen.value = !sidebarOpen.value;
    };

    const toggleMobileSidebar = () => {
        isMobileOpen.value = !isMobileOpen.value;
    };

    const closeMobileSidebar = () => {
        isMobileOpen.value = false;
    };

    const openMobileSidebar = () => {
        isMobileOpen.value = true;
    };

    return {
        sidebarOpen,
        isMobileOpen,

        toggleSidebar,
        toggleMobileSidebar,
        closeMobileSidebar,
        openMobileSidebar,
    };
}
