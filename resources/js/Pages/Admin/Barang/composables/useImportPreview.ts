import { ref } from "vue";
import { toast } from "vue-sonner";
import { postJson, firstErrorMessage } from "@/lib/http";

export type ImportStatus =
    | "baru"
    | "ada"
    | "mirip"
    | "duplikat_file"
    | "invalid";

export type ImportDecision = "lewati" | "daftar";

export interface ImportRow {
    baris: number;
    nama_barang: string;
    jenis: string;
    kategori: string;
    satuan: string;
    laboratorium: string;
    spesifikasi: string | null;
    gambar_temp: string | null;
    gambar_url: string | null;
    jenis_id: number | null;
    kategori_id: number | null;
    satuan_id: number | null;
    laboratorium_id: number | null;
    status: ImportStatus;
    pesan: string | null;
}

export function useImportPreview() {
    const file = ref<File | null>(null);
    const loading = ref(false);
    const rows = ref<ImportRow[]>([]);
    // Keputusan admin untuk baris berstatus "mirip", kunci = nomor baris Excel
    const decisions = ref<Record<number, ImportDecision>>({});

    const onFileChange = (event: Event) => {
        const input = event.target as HTMLInputElement;
        file.value = input.files?.[0] ?? null;
    };

    const preview = async () => {
        if (!file.value) return;

        loading.value = true;

        try {
            const body = new FormData();
            body.append("file", file.value);

            const data = await postJson<{ rows: ImportRow[] }>(
                stafPath("/admin/data-alat-bahan/import/preview"),
                body,
            );

            rows.value = data.rows ?? [];

            const next: Record<number, ImportDecision> = {};
            for (const row of rows.value) {
                if (row.status === "mirip") next[row.baris] = "lewati";
            }
            decisions.value = next;

            if (rows.value.length === 0) {
                toast.warning("Warning", {
                    description: "Tidak ada baris data yang terbaca di file ini.",
                });
            }
        } catch (error) {
            toast.error("Error", {
                description: firstErrorMessage(error, "Terjadi kesalahan saat memeriksa file."),
            });
        } finally {
            loading.value = false;
        }
    };

    const reset = () => {
        file.value = null;
        rows.value = [];
        decisions.value = {};
        loading.value = false;
    };

    return {
        file,
        loading,
        rows,
        decisions,
        onFileChange,
        preview,
        reset,
    };
}
