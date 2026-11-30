import { computed, onUnmounted, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import { peminjamanTujuanLabel } from "@/composables/usePeminjaman";
import { useServerPagination } from "@/composables/useServerPagination";
import { useUserRoute } from "@/composables/useUserRoute";
import { onRealtimeStatusPeminjaman } from "@/lib/realtimeReload";
import type { PaginatorMeta, Peminjaman } from "@/types/models";

// RIWAYAT PINJAMAN (mahasiswa): data lokal + realtime,
// pencarian, pilihan pengajuan, dan pagination server

export function useRiwayatPinjaman(props: { peminjamans: Peminjaman[]; riwayatMeta: PaginatorMeta }) {
    const to = useUserRoute();

    // --------------------------------------------------------
    // Data lokal + realtime status
    // --------------------------------------------------------

    const rows = ref<Peminjaman[]>(props.peminjamans.map((p) => ({ ...p })));

    watch(
        () => props.peminjamans,
        (baru) => {
            rows.value = baru.map((p) => ({ ...p }));
        },
    );

    const stopStatusRealtime = onRealtimeStatusPeminjaman((update) => {
        const index = rows.value.findIndex((p) => p.id === update.peminjaman_id);
        if (index === -1) return;

        // 1) Update instan: badge/status header langsung berubah.
        rows.value[index] = {
            ...rows.value[index],
            status: update.status as Peminjaman["status"],
        };

        // 2) Tarik ulang data dari server supaya status tiap barang (details)
        //    ikut segar, sehingga tombol "Ajukan Pengembalian" muncul tanpa refresh.
        router.reload({
            only: ["peminjamans", "riwayatMeta"],
        });
    });

    onUnmounted(stopStatusRealtime);

    // --------------------------------------------------------
    // Pagination server
    // --------------------------------------------------------

    const {
        currentPage,
        totalPages,
        goTo: goToPage,
    } = useServerPagination({
        url: to("riwayat"),
        meta: () => props.riwayatMeta,
    });

    // --------------------------------------------------------
    // Pencarian + pilihan pengajuan
    // --------------------------------------------------------

    const search = ref("");

    const filteredRows = computed(() => {
        const q = search.value.trim().toLowerCase();
        if (!q) return rows.value;

        return rows.value.filter(
            (loan) => peminjamanTujuanLabel(loan.tujuan).toLowerCase().includes(q) || (loan.catatan ?? "").toLowerCase().includes(q),
        );
    });

    const selectedLoanId = ref<number | null>(null);

    watch(
        () => rows.value,
        (loans) => {
            if (selectedLoanId.value !== null && !loans.some((loan) => loan.id === selectedLoanId.value)) {
                selectedLoanId.value = null;
            }
        },
    );

    // Kalau belum ada yang dipilih, otomatis tampilkan pengajuan pertama.
    const selectedLoan = computed<Peminjaman | null>(
        () => rows.value.find((loan) => loan.id === selectedLoanId.value) ?? filteredRows.value[0] ?? null,
    );
    const hasSelectedLoan = computed(() => selectedLoanId.value !== null && selectedLoan.value !== null);

    function selectLoan(id: number) {
        selectedLoanId.value = id;
    }

    return {
        search,
        filteredRows,
        selectedLoan,
        hasSelectedLoan,
        selectLoan,
        currentPage,
        totalPages,
        goToPage,
    };
}
