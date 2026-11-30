import { ref, computed, watch } from "vue";
import type { Barang } from "@/types/models";

export interface CartItem {
    barang_id: number;
    kode_barang: string;
    nama_barang: string;
    jenis_barang?: string;
    satuan: string;
    stok: number;
    jumlah: number;
}

const STORAGE_KEY = "simlab-cart";

const raw = typeof window !== "undefined" ? window.sessionStorage.getItem(STORAGE_KEY) : null;

function parseKeranjang(raw: string | null): CartItem[] {
    if (!raw) return [];

    try {
        const parsed: unknown = JSON.parse(raw);
        return Array.isArray(parsed) ? (parsed as CartItem[]) : [];
    } catch {
        return [];
    }
}

const initialItems: CartItem[] = parseKeranjang(raw);

const items = ref<CartItem[]>(initialItems);

watch(items, (val) => {
    if (typeof window !== "undefined") {
        window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(val));
    }
}, { deep: true });

export function kosongkanKeranjang(): void {
    items.value = [];
}

export function useKeranjang() {
    const totalBarang = computed(() => items.value.length);

    const totalKuantitas = computed(() =>
        items.value.reduce((sum, i) => sum + i.jumlah, 0),
    );

    const isEmpty = computed(() => items.value.length === 0);

    const tambah = (barang: Barang): boolean => {
        const existing = items.value.find((i) => i.barang_id === barang.id);

        if (existing) {
            existing.jumlah = Math.min(existing.jumlah + 1, barang.stok);
            return true;
        }

        items.value.push({
            barang_id: barang.id,
            kode_barang: barang.kode_barang,
            nama_barang: barang.nama_barang,
            jenis_barang: barang.jenis?.nama_jenis,
            satuan: barang.satuan?.nama_satuan ?? "",
            stok: barang.stok,
            jumlah: 1,
        });

        return true;
    };

    const hapus = (barangId: number): { item: CartItem; index: number } | null => {
        const index = items.value.findIndex((i) => i.barang_id === barangId);

        if (index === -1) {
            return null;
        }

        const item = items.value[index];
        items.value = items.value.filter((i) => i.barang_id !== barangId);

        return { item, index };
    };

    /**
     * Kembalikan barang yang baru dihapus ke posisi semula. Dipakai oleh
     * tombol "Urungkan" pada notifikasi hapus.
     */
    const pulihkan = (item: CartItem, index?: number) => {
        if (items.value.some((i) => i.barang_id === item.barang_id)) {
            return;
        }

        const posisi =
            index === undefined
                ? items.value.length
                : Math.min(Math.max(index, 0), items.value.length);

        const baru = [...items.value];
        baru.splice(posisi, 0, item);
        items.value = baru;
    };

    const ubahJumlah = (barangId: number, jumlah: number) => {
        const item = items.value.find((i) => i.barang_id === barangId);

        if (item) {
            if (jumlah <= 0) {
                hapus(barangId);
            } else {
                item.jumlah = Math.min(jumlah, item.stok);
            }
        }
    };

    const adaDiKeranjang = (barangId: number) =>
        items.value.some((i) => i.barang_id === barangId);

    return {
        items,
        totalBarang,
        totalKuantitas,
        isEmpty,
        tambah,
        hapus,
        pulihkan,
        ubahJumlah,
        kosongkan: kosongkanKeranjang,
        adaDiKeranjang,
    };
}