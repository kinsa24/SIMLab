import { onMounted, onUnmounted } from "vue";
import { router } from "@inertiajs/vue3";
import { toast } from "vue-sonner";

export function useFlashToasts() {
    let unsubscribe: (() => void) | undefined;

    onMounted(() => {
        unsubscribe = router.on("success", (event) => {
            const flash = event.detail.page.props.flash;

            if (!flash) return;

            if (flash.success) toast.success("Sukses", { description: flash.success });
            if (flash.warning) toast.warning("Warning", { description: flash.warning });
            if (flash.error) toast.error("Error", { description: flash.error });
        });
    });

    onUnmounted(() => {
        unsubscribe?.();
    });
}