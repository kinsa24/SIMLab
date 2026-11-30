import { router } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch } from "vue";
import type { PaginatorMeta } from "@/types/models";

type QueryValue = string | number | null | undefined | (string | number)[];
type QueryParams = Record<string, QueryValue>;

interface UseServerPaginationOptions {
    /** Path halaman list tanpa query, contoh: "/admin/peminjaman" */
    url: string;
    /** Meta paginator dari props Inertia — sumber kebenaran halaman saat ini */
    meta: () => PaginatorMeta;
    /** Filter bisnis halaman; dipanggil ulang setiap navigasi (milik composable halaman) */
    params?: () => QueryParams;
    /** Nama query param halaman (default "page"); dipakai halaman dengan 2 paginator di 1 URL */
    pageParam?: string;
}

/**
 * Mekanisme generik server-side pagination + query string.
 * Business logic filter/tetap di composable masing-masing halaman.
 */
export function useServerPagination({ url, meta, params, pageParam = "page" }: UseServerPaginationOptions) {
    const currentPage = computed(() => meta().current_page);
    const totalPages = computed(() => meta().last_page);
    const total = computed(() => meta().total);
    const perPage = computed(() => meta().per_page);

    /**
     * Status permintaan server halaman ini (pagination/filter).
     * Dipakai tabel untuk menampilkan skeleton selama menunggu data.
     */
    const loading = ref(false);

    // "Visit terakhir menang": visit lama yang selesai belakangan tidak boleh
    // mematikan skeleton milik visit baru yang masih berjalan.
    let visitToken = 0;

    const mulaiVisit = (): number => {
        visitToken += 1;
        loading.value = true;
        return visitToken;
    };

    const akhiriVisit = (token: number): void => {
        if (token === visitToken) loading.value = false;
    };

    const buildQuery = (page: number): QueryParams => {
        const query: QueryParams = { ...(params?.() ?? {}) };

        // URL bersih: buang param kosong (""/null/[]) — tidak ada ?q=&jenis[]=
        for (const [key, value] of Object.entries(query)) {
            if (
                value === undefined ||
                value === null ||
                value === "" ||
                (Array.isArray(value) && value.length === 0)
            ) {
                delete query[key];
            }
        }

        // Halaman pertama adalah default: tidak ditulis di URL (?page=1 dihapus)
        if (page > 1) {
            query[pageParam] = page;
        } else {
            delete query[pageParam];
        }

        return query;
    };

    /** Timer debounce apply(); dideklarasikan di atas agar goTo dan unmount bisa membatalkannya */
    let applyTimer: ReturnType<typeof setTimeout> | null = null;

    const cancelApply = () => {
        if (applyTimer) {
            clearTimeout(applyTimer);
            applyTimer = null;
        }
    };

    /** Pindah halaman (history push) */
    const goTo = (page: number) => {
        if (page < 1 || page > totalPages.value || page === currentPage.value) return;

        // goTo sudah membawa filter terbaru lewat params(). Batalkan apply() yang masih
        // menunggu, supaya tidak menembak belakangan dan menarik halaman kembali ke 1.
        cancelApply();

        const token = mulaiVisit();
        router.get(url, buildQuery(page), {
            preserveState: true,
            preserveScroll: false,
            onFinish: () => akhiriVisit(token),
            onCancel: () => akhiriVisit(token),
        });
    };

    /** Terapkan filter/search terkini: reset ke halaman pertama (replace, debounce 300ms) */
    const apply = () => {
        cancelApply();

        applyTimer = setTimeout(() => {
            applyTimer = null;
            const token = mulaiVisit();
            router.get(url, buildQuery(1), {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => akhiriVisit(token),
                onCancel: () => akhiriVisit(token),
            });
        }, 300);
    };

    // Koreksi halaman kosong: jika halaman saat ini melewati halaman terakhir
    // (misalnya item terakhir di halaman terakhir baru dihapus, atau ?page=99 diketik
    // langsung), arahkan ke halaman terakhir yang valid.
    watch(
        () => [meta().current_page, meta().last_page] as const,
        ([page, last]) => {
            if (page > last) {
                router.get(url, buildQuery(last), {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                });
            }
        },
        { immediate: true },
    );

    // Jangan biarkan timer apply() menarik pengguna kembali setelah pindah halaman
    onBeforeUnmount(cancelApply);

    return { currentPage, totalPages, total, perPage, goTo, apply, loading };
}
