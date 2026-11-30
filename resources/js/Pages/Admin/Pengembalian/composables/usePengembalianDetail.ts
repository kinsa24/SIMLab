import { ref, computed, watch, toValue } from "vue";
import type { MaybeRefOrGetter } from "vue";
import { router } from "@inertiajs/vue3";
import type { Peminjaman } from "@/types/models";

// PROSES PENGEMBALIAN (POPUP)

export type KondisiKembali = "baik" | "rusak";

export interface FormItemPengembalian {
    detail_id: number;
    kondisi: KondisiKembali;
    jumlah_kondisi: number;
}

export function usePengembalianDetail(
    peminjaman: MaybeRefOrGetter<Peminjaman | null>,
    onSubmitted?: () => void,
) {
    const returnItems = computed(() =>
        (toValue(peminjaman)?.details ?? []).filter(
            (d) => d.status === "menunggu_pengembalian",
        ),
    );

    const formItems = ref<FormItemPengembalian[]>([]);
    const errors = ref<Record<string, string>>({});
    const isSubmitting = ref(false);

    function initForm() {
        formItems.value = returnItems.value.map((d) => ({
            detail_id: d.id,
            kondisi: "baik" as KondisiKembali,
            jumlah_kondisi: 1,
        }));
        errors.value = {};
    }

    initForm();

    watch(
        () => toValue(peminjaman)?.id,
        () => initForm(),
    );

    function clamp(n: number, min: number, max: number) {
        if (Number.isNaN(n)) return min;
        return Math.min(Math.max(n, min), max);
    }

    function setKondisi(index: number, value: KondisiKembali) {
        const item = formItems.value[index];
        if (!item) return;

        item.kondisi = value;
        item.jumlah_kondisi = 1;
    }

    function setJumlahKondisi(index: number, value: number) {
        const item = formItems.value[index];
        const d = item ? returnItems.value.find((x) => x.id === item.detail_id) : undefined;
        if (!item || !d) return;

        item.jumlah_kondisi = clamp(Number(value), 1, d.jumlah);
    }

    function isRowInvalid(index: number): boolean {
        const item = formItems.value[index];
        const d = item ? returnItems.value.find((x) => x.id === item.detail_id) : undefined;
        if (!item || !d) return true;
        if (item.kondisi === "baik") return false;

        return item.jumlah_kondisi < 1 || item.jumlah_kondisi > d.jumlah;
    }

    const hasError = computed(() =>
        formItems.value.some((_, index) => isRowInvalid(index)),
    );

    const isEmpty = computed(() => returnItems.value.length === 0);

    const serverErrorMessages = computed(() =>
        Object.values(errors.value).filter(Boolean),
    );

    const submit = () => {
        if (hasError.value || isSubmitting.value) return;

        const peminjamanId = toValue(peminjaman)?.id;
        if (!peminjamanId) return;

        errors.value = {};
        isSubmitting.value = true;

        const items = returnItems.value.map((d) => {
            const form = formItems.value.find((f) => f.detail_id === d.id);
            const nonBaik = form?.kondisi !== undefined && form.kondisi !== "baik";

            return {
                detail_id: d.id,
                jumlah_baik: nonBaik ? d.jumlah - (form?.jumlah_kondisi ?? 0) : d.jumlah,
                jumlah_rusak: nonBaik ? form?.jumlah_kondisi ?? 0 : 0,
            };
        });

        router.post(
            stafPath(`/admin/pengembalian/${peminjamanId}/kembalikan`),
            { items },
            {
                preserveScroll: true,
                onSuccess: () => onSubmitted?.(),
                onFinish: () => {
                    isSubmitting.value = false;
                },
                onError: (err) => {
                    errors.value = err;
                },
            },
        );
    };

    return {
        returnItems,
        formItems,
        errors,
        isSubmitting,
        hasError,
        isEmpty,
        serverErrorMessages,
        isRowInvalid,
        setKondisi,
        setJumlahKondisi,
        submit,
    };
}
