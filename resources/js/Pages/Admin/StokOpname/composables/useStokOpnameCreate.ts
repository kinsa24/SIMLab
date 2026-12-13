import { ref, computed } from "vue";
import { useForm, router } from "@inertiajs/vue3";
import type { Barang, Laboratorium } from "@/types/models";
import { useStokOpnameCreateLeaveGuard } from "./useStokOpnameCreateLeaveGuard";
import { toDatetimeLocal } from "@/utils/date";

interface CreateItem {
    barang_id: number;
    stok_sistem: number;
    terpinjam: number;
    stok_fisik: number;
    stok_bekas_sistem: number;
    stok_bekas_fisik: number;
    keterangan: string;
    keterangan_bekas: string;
}

interface CreateForm {
    kegiatan_id: number | "";
    sumber: string;
    periode: string;
    tanggal_opname: string;
    laboratorium_id: number | "";
    finalize: boolean;
    items: CreateItem[];
}

export interface SumberPengadaanOption {
    sumber: string | null;
    periode: string;
    nama: string;
    kegiatan_id: number | null;
    /** Laboratorium yang sudah punya opname pada identitas ini. */
    lab_terpakai: number[];
}

export interface KegiatanInfo {
    id: number;
    nama: string;
    sumber: string | null;
    periode: string | null;
    tanggal: string;
}

export interface CreateDisplayItem {
    index: number;
    barang_id: number;
    stok_sistem: number;
    terpinjam: number;
    stok_fisik: number;
    stok_bekas_sistem: number;
    stok_bekas_fisik: number;
    is_alat: boolean;
    kode_barang: string;
    nama_barang: string;
    nama_jenis: string;
    satuan: string;
    keterangan: string;
    keterangan_bekas: string;
}

export function useStokOpnameCreate(
    barangs: Barang[],
    laboratoriums: Laboratorium[],
    terpinjamMap: Record<string, number>,
    stokBekasMap: Record<string, number>,
    kegiatan: KegiatanInfo | null = null,
) {
    const barangLookup = new Map<number, Barang>();

    for (const b of barangs) {
        barangLookup.set(b.id, b);
    }

    const form = useForm<CreateForm>({
        kegiatan_id: kegiatan?.id ?? "",
        sumber: kegiatan?.sumber ?? "",
        periode: kegiatan?.periode ?? "",
        // Tiap laboratorium punya tanggal + jam opname sendiri. Default jam
        // saat ini supaya opname lab yang berbeda tidak menumpuk di satu waktu.
        tanggal_opname: toDatetimeLocal(new Date()),
        laboratorium_id: "",
        finalize: false,
        items: [],
    });

    /**
     * Saat menambah lab dari halaman identitas, sumber pengadaan dan tanggal
     * dikunci supaya opname masuk ke identitas yang sama.
     */
    const kegiatanLocked = computed(() => kegiatan !== null);

    const tanggalAwal = form.tanggal_opname;

    function buildItems() {
        const labId = form.laboratorium_id;

        const list =
            labId === ""
                ? []
                : barangs.filter((b) => b.laboratorium_id === labId);

        form.items = list.map((b) => {
            const isAlat = b.jenis?.wajib_dikembalikan ?? false;
            const stokBekas = isAlat ? (stokBekasMap[b.id] ?? 0) : 0;

            return {
                barang_id: b.id,
                stok_sistem: b.stok,
                terpinjam: terpinjamMap[b.id] ?? 0,
                stok_fisik: b.stok,
                stok_bekas_sistem: stokBekas,
                stok_bekas_fisik: stokBekas,
                keterangan: "",
                keterangan_bekas: "",
            };
        });
    }

    const displayItems = computed<CreateDisplayItem[]>(() =>
        form.items.map((item, index) => {
            const barang = barangLookup.get(item.barang_id);

            return {
                ...item,
                index,
                is_alat: barang?.jenis?.wajib_dikembalikan ?? false,
                kode_barang: barang?.kode_barang ?? "",
                nama_barang: barang?.nama_barang ?? "",
                nama_jenis: barang?.jenis?.nama_jenis ?? "",
                satuan: barang?.satuan?.nama_satuan ?? "",
            };
        }),
    );

    const search = ref("");

    // Tab "Barang Baru": seluruh barang di laboratorium terpilih.
    const filteredItems = computed(() => {
        const keyword = search.value.trim().toLowerCase();

        return displayItems.value.filter(
            (item) => !keyword || item.nama_barang.toLowerCase().includes(keyword),
        );
    });

    // Tab "Barang Sisa": hanya alat (yang punya stok bekas).
    const bekasItems = computed(() => displayItems.value.filter((item) => item.is_alat));

    const bekasSearch = ref("");

    const bekasFilteredItems = computed(() => {
        const keyword = bekasSearch.value.trim().toLowerCase();

        return bekasItems.value.filter(
            (item) => !keyword || item.nama_barang.toLowerCase().includes(keyword),
        );
    });

    const isSubmitting = ref(false);

    /** Sumber pengadaan wajib dipilih saat membuat identitas baru. */
    const sumberKurang = computed(
        () => !kegiatanLocked.value && form.sumber.trim() === "",
    );

    const submit = (finalize: boolean) => {
        if (sumberKurang.value) {
            form.setError("sumber", "Sumber pengadaan wajib dipilih.");
            return;
        }

        isSubmitting.value = true;
        form.finalize = finalize;

        form.post(stafPath("/admin/stok-opname"), {
            onFinish: () => {
                isSubmitting.value = false;
            },
        });
    };

    const hasChanges = computed(() => {
        if (form.tanggal_opname !== tanggalAwal) {
            return true;
        }

        return form.items.some(
            (item) =>
                typeof item.stok_fisik === "number" &&
                (item.stok_fisik !== item.stok_sistem ||
                    item.stok_bekas_fisik !== item.stok_bekas_sistem ||
                    item.keterangan.trim() !== "" ||
                    item.keterangan_bekas.trim() !== ""),
        );
    });

    const showConfirmDialog = ref(false);
    const showCancelDialog = ref(false);

    const requestFinalize = () => {
        showConfirmDialog.value = true;
    };

    const confirmFinalize = () => {
        showConfirmDialog.value = false;
        submit(true);
    };

    const requestProgress = () => {
        submit(false);
    };

    const requestCancel = () => {
        if (!hasChanges.value) {
            confirmCancel();
            return;
        }

        showCancelDialog.value = true;
    };

    const confirmCancel = () => {
        showCancelDialog.value = false;
        leaveGuard.isLeaving.value = true;
        router.visit(stafPath("/admin/stok-opname"));
    };

    const leaveGuard = useStokOpnameCreateLeaveGuard(
        form,
        hasChanges,
        isSubmitting,
    );

    return {
        form,
        laboratoriums,
        kegiatanLocked,
        sumberKurang,
        buildItems,
        displayItems,
        filteredItems,
        bekasItems,
        bekasFilteredItems,
        search,
        bekasSearch,
        isSubmitting,
        hasChanges,
        showConfirmDialog,
        requestFinalize,
        confirmFinalize,
        requestProgress,
        showCancelDialog,
        requestCancel,
        confirmCancel,
        ...leaveGuard,
    };
}
