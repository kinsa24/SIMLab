import { computed, shallowRef, type Component } from "vue";
import { router } from "@inertiajs/vue3";
import { skeletonUntuk } from "@/Components/Skeleton/registry";

/**
 * Skeleton halaman tujuan saat navigasi Inertia.
 *
 * Inertia tetap menampilkan halaman lama sampai respons datang, jadi skeleton
 * dirender sebagai lapisan di atas area konten (lihat `NavigasiSkeleton.vue`).
 *
 * Aturan pemilihan:
 * - hanya visit GET antarhalaman;
 * - `preserveState` (pagination/filter) dan `only` (partial reload/realtime)
 *   dilewati supaya skeleton internal tabel tetap terlihat;
 * - tujuan yang pathname-nya sama dengan halaman sekarang tidak dianggap
 *   navigasi baru.
 *
 * Listener dipasang sekali di tingkat modul agar tidak berlipat setiap kali
 * layout dipasang ulang.
 */
const tujuan = shallowRef<Component | null>(null);
let terpasang = false;

function pasangListener() {
    if (terpasang || typeof window === "undefined") {
        return;
    }

    terpasang = true;

    router.on("start", (event) => {
        const visit = event.detail.visit;

        tujuan.value = null;

        if (visit.method !== "get" || visit.preserveState || visit.only.length > 0) {
            return;
        }

        if (visit.url.pathname === window.location.pathname) {
            return;
        }

        tujuan.value = skeletonUntuk(visit.url.pathname);
    });

    const kosongkan = () => {
        tujuan.value = null;
    };

    router.on("finish", kosongkan);
    router.on("cancel", kosongkan);
}

export function useNavigasiSkeleton() {
    pasangListener();

    return {
        tujuan,
        aktif: computed(() => tujuan.value !== null),
    };
}
