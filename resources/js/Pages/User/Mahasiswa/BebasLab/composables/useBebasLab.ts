import { ref, computed, type Ref } from "vue";
import { router } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import { useUserRoute } from "@/composables/useUserRoute";
import type { SuratBebasLab, PinjamanBelumKembali, BebasLabPageState } from "@/types/models";

export function useBebasLab(
    surat: Ref<SuratBebasLab | null>,
    pinjamanList: Ref<PinjamanBelumKembali[]>,
) {
    const to = useUserRoute();

    // Selalu mulai dari "idle" (tombol Cek) kalau belum ada surat.
    // Status tanggungan baru ditampilkan setelah user menekan Cek,
    // jadi keluar-masuk menu otomatis kembali ke keadaan awal.
    const state = ref<BebasLabPageState>(surat.value ? "done" : "idle");

    const hasSurat = computed(() => !!surat.value);
    const jumlahBelumKembali = computed(() => pinjamanList.value.length);

    let prevState: BebasLabPageState = state.value;
    let cancelled = false;

    function cancel() {
        cancelled = true;
        state.value = prevState;
    }

    function checkStatus() {
        prevState = state.value;
        cancelled = false;
        state.value = "checking";

        const delay = new Promise<void>((resolve) => setTimeout(resolve, 3000 + Math.random() * 1000));

        const fetchData = new Promise<void>((resolve) =>
            router.reload({
                only: ["surat", "pinjamanList"],
                onFinish: () => resolve(),
            }),
        );

        Promise.all([delay, fetchData]).then(() => {
            if (cancelled) return;
            if (surat.value) {
                state.value = "done";
                toast.info("Surat sudah ada", {
                    description: "Kamu sudah memiliki surat bebas lab.",
                });
            } else if (pinjamanList.value.length > 0) {
                state.value = "not_eligible";
                toast.error("Belum memenuhi syarat", {
                    description: "Kembalikan semua barang sebelum membuat surat bebas lab.",
                });
            } else {
                state.value = "clean";
                toast.success("Peminjaman bersih", {
                    description: "Tidak ada pinjaman aktif. Kamu bisa membuat surat bebas lab.",
                });
            }
        });
    }

    function generateSurat(data: { alamat: string; no_hp: string }) {
        prevState = state.value;
        cancelled = false;
        state.value = "checking";

        // Tab dibuka sekarang, saat klik masih dihitung sebagai gesture user.
        // Kalau ditunda sampai token siap, browser memblokirnya sebagai popup.
        const tab = window.open("", "_blank");

        router.post(to("bebas-lab.generate"), data, {
            onFinish: () => {
                router.reload({
                    only: ["surat"],
                    onFinish: () => {
                        if (cancelled) {
                            tab?.close();
                            return;
                        }

                        if (!surat.value) {
                            tab?.close();
                            return;
                        }

                        state.value = "done";
                        toast.success("Surat berhasil dibuat", {
                            description: "Dokumen dibuka di tab baru.",
                        });

                        bukaSurat(tab);
                    },
                });
            },
            onError: () => tab?.close(),
        });
    }

    /**
     * Arahkan tab kosong ke penampil PDF. Bila popup diblokir, buka tab baru
     * langsung dari klik ini; bila masih gagal, pakai tab yang sama.
     */
    function bukaSurat(tab: Window | null) {
        if (!surat.value) return;

        const url = to("bebas-lab.unduh", { token: surat.value.token });

        if (tab) {
            tab.location.replace(url);
            return;
        }

        const baru = window.open(url, "_blank");

        if (!baru) {
            window.location.href = url;
        }
    }

    function unduhUlang() {
        bukaSurat(null);
    }

    return {
        state,
        hasSurat,
        jumlahBelumKembali,
        checkStatus,
        cancel,
        generateSurat,
        unduhUlang,
    };
}
