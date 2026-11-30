import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import { flashFailed } from "@/lib/flash";
import { useImportPreview, type ImportDecision, type ImportRow, type ImportStatus } from "./useImportPreview";

export type { ImportDecision, ImportRow, ImportStatus };

export function useImportBarang(onDone: () => void) {
    const { file, loading, rows, decisions, onFileChange, preview, reset } = useImportPreview();

    const submitting = ref(false);

    const ringkasan = computed<Record<ImportStatus, number>>(() => {
        const result: Record<ImportStatus, number> = {
            baru: 0,
            ada: 0,
            mirip: 0,
            duplikat_file: 0,
            invalid: 0,
        };

        for (const row of rows.value) {
            result[row.status]++;
        }

        return result;
    });

    const rowsToRegister = computed(() =>
        rows.value.filter(
            (r) =>
                r.status === "baru" ||
                (r.status === "mirip" && decisions.value[r.baris] === "daftar") ||
                (r.status === "ada" && Boolean(r.gambar_temp)),
        ),
    );

    const jumlahBarangBaru = computed(
        () =>
            rowsToRegister.value.filter(
                (r) =>
                    r.status === "baru" ||
                    (r.status === "mirip" && decisions.value[r.baris] === "daftar"),
            ).length,
    );
    const jumlahFotoDiperbarui = computed(
        () => rowsToRegister.value.filter((r) => r.status === "ada").length,
    );
    const jumlahDiproses = computed(() => rowsToRegister.value.length);

    const submit = () => {
        if (jumlahDiproses.value === 0) return;

        const payload = rowsToRegister.value.map((r) => ({
            nama_barang: r.nama_barang,
            jenis_id: r.jenis_id,
            kategori_id: r.kategori_id,
            satuan_id: r.satuan_id,
            laboratorium_id: r.laboratorium_id,
            spesifikasi: r.spesifikasi,
            gambar_temp: r.gambar_temp,
        }));

        router.post(
            stafPath("/admin/data-alat-bahan/import"),
            { rows: payload },
            {
                preserveScroll: true,
                onStart: () => (submitting.value = true),
                onSuccess: (page) => {
                    if (flashFailed(page)) {
                        return;
                    }

                    reset();
                    onDone();
                },
                onError: () =>
                    toast.error("Error", {
                        description: "Gagal menyimpan perubahan. Periksa ulang file.",
                    }),
                onFinish: () => (submitting.value = false),
            },
        );
    };

    return {
        file,
        loading,
        submitting,
        rows,
        decisions,
        ringkasan,
        jumlahBarangBaru,
        jumlahFotoDiperbarui,
        jumlahDiproses,
        onFileChange,
        preview,
        submit,
        reset,
    };
}
