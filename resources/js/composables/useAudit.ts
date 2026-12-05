import { ref, watch, type Ref } from "vue";
import { usePage } from "@inertiajs/vue3";
import { getJson } from "@/lib/http";
import type { AuditEntri, AuditRingkas } from "@/types/models";

// Jejak audit sebuah baris (label kecil di modal admin).
// Endpoint hanya mengizinkan admin; laboran memakai komponen halaman yang
// sama, jadi permintaan dilewati lebih awal agar tidak menghasilkan 403.

const KOSONG: AuditRingkas = { ubah: null, verifikasi: null };

export function useAudit(
    tipe: string,
    id: Ref<number | null | undefined>,
) {
    const data = ref<AuditRingkas>({ ...KOSONG });
    const halaman = usePage();
    const bolehMemuat = () => halaman.props.auth?.user?.role === "admin";

    const muat = async (nilai: number | null | undefined) => {
        if (!nilai || !bolehMemuat()) {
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
