import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";
import type { StokOpname } from "@/types/models";
import { tanggalSaja } from "@/utils/date";

export function useStokOpnameFinalize(opname: StokOpname) {
    const isEditable = computed(() => opname.status === "berjalan");

    const finalizing = ref(false);
    const showFinalizeDialog = ref(false);

    const requestFinalize = () => {
        showFinalizeDialog.value = true;
    };

    const confirmFinalize = () => {
        finalizing.value = true;
        showFinalizeDialog.value = false;

        router.post(
            stafPath(`/admin/stok-opname/${tanggalSaja(opname.tanggal_opname)}/${opname.id}/selesai`),
            {},
            {
                onFinish: () => {
                    finalizing.value = false;
                },
            },
        );
    };

    return {
        isEditable,
        finalizing,
        showFinalizeDialog,
        requestFinalize,
        confirmFinalize,
    };
}
