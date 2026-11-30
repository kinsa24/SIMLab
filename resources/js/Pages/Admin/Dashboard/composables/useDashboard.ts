import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { useGreeting } from "@/composables/useGreeting";

export function useDashboard() {
    const page = usePage();
    const user = computed(
        () =>
            (page.props.auth as { user?: { nama_lengkap?: string } } | undefined)
                ?.user,
    );
    const displayName = computed(() => user.value?.nama_lengkap ?? "");

    const { greetingText } = useGreeting();

    return {
        displayName,
        greetingText,
    };
}
