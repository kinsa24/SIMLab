import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

/**
 * True hanya saat login redirect (admin) dengan flag ?welcome=1 di URL.
 * Navigasi menu lain tidak membawa flag — animasi tidak jalan.
 */
export function useWelcomeAnim() {
    const page = usePage();

    const welcome = computed(() => {
        const query = page.url.includes("?") ? page.url.split("?")[1] : "";
        return new URLSearchParams(query).get("welcome") === "1";
    });

    return { welcome };
}
