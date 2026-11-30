import { onMounted, onUnmounted, ref } from "vue";
import type { ComputedRef, Ref } from "vue";
import type { RequestPayload } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import type { useForm } from "@inertiajs/vue3";

type CreateForm = ReturnType<typeof useForm<{
    kegiatan_id: number | "";
    sumber: string;
    periode: string;
    tanggal_opname: string;
    laboratorium_id: number | "";
    finalize: boolean;
    items: Array<{
        barang_id: number;
        stok_sistem: number;
        terpinjam: number;
        stok_fisik: number;
        stok_bekas_sistem: number;
        stok_bekas_fisik: number;
        keterangan: string;
    }>;
}>>;

export function useStokOpnameCreateLeaveGuard(
    form: CreateForm,
    hasChanges: ComputedRef<boolean>,
    isSubmitting: Ref<boolean>,
) {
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
            if (form.processing || isSubmitting.value || isLeaving.value) {
                return;
            }

            if (event.detail.visit.method === "post" && event.detail.visit.url.pathname === "/logout") {
                return;
            }

            if (!hasChanges.value) {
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

    onUnmounted(() => unsubscribeLeave?.());

    return {
        showLeaveDialog,
        isLeaving,
        pendingVisit,
        confirmLeave,
        cancelLeave,
    };
}
