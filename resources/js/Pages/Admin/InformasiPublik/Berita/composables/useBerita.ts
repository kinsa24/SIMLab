import { ref, type Ref } from "vue";
import type { BeritaAdmin, BeritaKategori, BeritaStatus } from "@/types/informasiPublik";
import { useClientCrud } from "@/composables/useClientCrud";
import { toDatetimeLocal } from "@/utils/date";

export interface BeritaForm {
    judul: string;
    kategori: BeritaKategori;
    ringkasan: string;
    isi: string;
    status: BeritaStatus;
    tanggal_terbit: string;
    gambar_sampul: File | null;
}

export function useBerita(beritas: Ref<BeritaAdmin[]>) {
    const filterStatus = ref("");
    const filterKategori = ref("");

    const { crud, filteredItems, currentPage, totalPages, total, perPage, goToPage, apply, loading } =
        useClientCrud<BeritaAdmin, BeritaForm>({
            items: beritas,
            // Filter diproses di browser (semua berita sudah dimuat sekali).
            extraFilter: (item) =>
                (filterStatus.value === "" || item.status === filterStatus.value) &&
                (filterKategori.value === "" || item.kategori === filterKategori.value),
            formDefaults: {
                judul: "",
                kategori: "berita",
                ringkasan: "",
                isi: "",
                status: "draf",
                tanggal_terbit: "",
                gambar_sampul: null,
            },
            toForm: (item) => ({
                judul: item.judul,
                kategori: item.kategori,
                ringkasan: item.ringkasan ?? "",
                isi: item.isi,
                status: item.status,
                tanggal_terbit: item.tanggal_terbit ? toDatetimeLocal(item.tanggal_terbit) : "",
                gambar_sampul: null,
            }),
            searchFields: (item) => [item.judul],
            urls: {
                store: stafPath("/admin/informasi-publik/berita"),
                update: (id) => stafPath(`/admin/informasi-publik/berita/${id}`),
                destroy: (id) => stafPath(`/admin/informasi-publik/berita/${id}`),
            },
        });

    return {
        ...crud,
        filteredItems,
        filterStatus,
        filterKategori,
        apply,
        currentPage,
        totalPages,
        total,
        perPage,
        goToPage,
        loading,
    };
}