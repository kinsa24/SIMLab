import { ref, watch, type Ref } from "vue";
import { getJson } from "@/lib/http";
import type { AuditEntri, AuditRingkas } from "@/types/models";

// Jejak audit sebuah baris (label kecil di modal admin).
// Endpoint hanya mengizinkan admin; laboran menerima 403 dan
// label otomatis kosong (tanpa error tampil).

const KOSONG: AuditRingkas = { ubah: null, verifikasi: null };

export function useAudit(
    tipe: string,
    id: Ref<number | null | undefined>,
) {
    const data = ref<AuditRingkas>({ ...KOSONG });

    const muat = async (nilai: number | null | undefined) => {
        if (!nilai) {
            data.value = { ...KOSONG };
            return;
        }

        try {
            const res = await getJson(`/admin/audit/${tipe}/${nilai}`);

            data.value = {
                ubah: (res.ubah as AuditEntri | null) ?? null,
                verifikasi: (res.verifikasi as AuditEntri | null) ?? null,
            };
        } catch {
            data.value = { ...KOSONG };
        }
    };

    watch(
        id,
        (nilai) => {
            void muat(nilai);
        },
        { immediate: true },
    );

    return { data };
}
