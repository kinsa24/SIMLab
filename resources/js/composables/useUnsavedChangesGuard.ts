import { ref, onMounted, onUnmounted, type ComputedRef } from "vue";
import { router } from "@inertiajs/vue3";
import type { RequestPayload } from "@inertiajs/core";

export function useUnsavedChangesGuard(options: {
    hasChanges: ComputedRef<boolean>;
    isBusy?: () => boolean;
}) {
    const showLeaveDialog = ref(false);
    const isLeaving = ref(false);

    const pendingVisit = ref<{
        url: string | URL;
        method: string;
        data?: RequestPayload;
    } | null>(null);

    const confirmLeave = () => {
        showLeaveDialog.value = false;

        const visit = pendingVisit.value;
        pendingVisit.value = null;

        if (!visit) {
            isLeaving.value = false;
            return;
        }

        isLeaving.value = true;

        router.visit(visit.url, {
            method: visit.method as "get" | "post" | "put" | "patch" | "delete",
            data: visit.data,
        });
    };

    const cancelLeave = () => {
        showLeaveDialog.value = false;
        pendingVisit.value = null;
    };

    let unsubscribeLeave: (() => void) | undefined;

    onMounted(() => {
        unsubscribeLeave = router.on("before", (event) => {
            if (isLeaving.value || options.isBusy?.()) {
                return;
            }

            // Logout lewat navbar tidak perlu dialog konfirmasi keluar
            if (event.detail.visit.method === "post" && event.detail.visit.url.pathname === "/logout") {
                return;
            }

            if (!options.hasChanges.value) {
                return;
            }

            event.preventDefault();

            const visit = event.detail.visit;
            pendingVisit.value = {
                url: visit.url,
                method: visit.method,
                data: visit.data,
            };
            showLeaveDialog.value = true;
        });
    });

    onUnmounted(() => {
        unsubscribeLeave?.();
    });

    return {
        showLeaveDialog,
        isLeaving,
        pendingVisit,
        confirmLeave,
        cancelLeave,
    };
}
