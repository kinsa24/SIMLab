import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

/**
 * Sapaan dashboard — satu-satunya tempat `flash.isFirstLogin` dibaca.
 * Login pertama: "Selamat datang", selain itu: "Selamat datang kembali".
 */
export function useGreeting() {
    const page = usePage();

    const greetingText = computed(() =>
        page.props.flash?.isFirstLogin
            ? "Selamat datang"
            : "Selamat datang kembali",
    );

    return { greetingText };
}
