import { computed, onUnmounted, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import { useUserRoute } from "@/composables/useUserRoute";
import { MAX_FOTO_MB } from "@/composables/useRequestBarangMeta";

export interface OpsiJenis {
    value: number;
    label: string;
}

export interface OpsiKebutuhan {
    value: string;
    label: string;
}

/** Soal dari endpoint cek-serupa (barang katalog yang mirip). */
export interface BarangSerupa {
    id: number;
    nama_barang: string;
    kode_barang: string | null;
}

/** Jeda debounce sebelum memanggil cek-serupa (ms). */
const JEDA_CEK_MS = 400;

/**
 * Logika halaman "Usulan Barang" sisi pengguna: form pengajuan, pengecekan
 * barang katalog yang serupa (debounce), validasi foto di klien, dan submit.
 *
 * Opsi jenis & kebutuhan datang dari backend sebagai props; tidak ada
 * label yang di-hardcode di sini.
 */
export function useRequestBarang(jenisOptions: OpsiJenis[], kebutuhanOptions: OpsiKebutuhan[]) {
    const to = useUserRoute();

    const form = useForm({
        nama_barang: "",
        spesifikasi: "",
        jenis_id: "" as number | "",
        jumlah: 1 as number | "",
        kebutuhan: "",
        mata_kuliah: "",
        keterangan: "",
        foto: null as File | null,
    });

    /* ── Cek barang katalog yang serupa (debounce) ── */
    const serupa = ref<BarangSerupa[]>([]);
    let timer: ReturnType<typeof setTimeout> | undefined;

    async function cariSerupa(nama: string) {
        try {
            const { data } = await window.axios.get<{ items: BarangSerupa[] }>(
                to("request-barang.cek-serupa"),
                { params: { nama } },
            );

            // Abaikan hasil basi bila nama sudah berubah lagi.
            if (nama.trim() !== form.nama_barang.trim()) {
                return;
            }

            serupa.value = data.items ?? [];
        } catch {
            serupa.value = [];
        }
    }

    watch(
        () => form.nama_barang,
        (nama) => {
            if (timer) {
                clearTimeout(timer);
            }

            const teks = (nama ?? "").trim();

            if (teks.length < 3) {
                serupa.value = [];
                return;
            }

            timer = setTimeout(() => void cariSerupa(teks), JEDA_CEK_MS);
        },
    );

    onUnmounted(() => {
        if (timer) {
            clearTimeout(timer);
        }
    });

    const adaSerupa = computed(() => serupa.value.length > 0);

    /* ── Mata kuliah hanya untuk kebutuhan praktikum ── */
    const butuhMataKuliah = computed(() => form.kebutuhan === "praktikum");

    watch(
        () => form.kebutuhan,
        (kebutuhan) => {
            if (kebutuhan !== "praktikum") {
                form.mata_kuliah = "";
            }
        },
    );

    /* ── Foto barang (opsional, validasi di klien) ── */
    const fotoError = ref<string | null>(null);
    const fotoPreview = ref<string | null>(null);

    function lepasPratinjau() {
        if (fotoPreview.value) {
            URL.revokeObjectURL(fotoPreview.value);
            fotoPreview.value = null;
        }
    }

    function pilihFoto(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0] ?? null;
        fotoError.value = null;

        if (!file) {
            form.foto = null;
            return;
        }

        if (file.type !== "image/jpeg" && file.type !== "image/png") {
            fotoError.value = "Foto harus berformat JPG atau PNG.";
            form.foto = null;
            input.value = "";
            return;
        }

        if (file.size > MAX_FOTO_MB * 1024 * 1024) {
            fotoError.value = `Ukuran foto maksimal ${MAX_FOTO_MB} MB.`;
            form.foto = null;
            input.value = "";
            return;
        }

        lepasPratinjau();
        form.foto = file;
        form.clearErrors("foto");
        fotoPreview.value = URL.createObjectURL(file);
    }

    function hapusFoto(input?: HTMLInputElement | null) {
        lepasPratinjau();
        form.foto = null;
        fotoError.value = null;

        if (input) {
            input.value = "";
        }
    }

    /* ── Reset & submit ── */
    function kosongkanForm() {
        form.reset();
        form.clearErrors();
        serupa.value = [];
        hapusFoto();
    }

    function submit() {
        form.post(to("request-barang.store"), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Usulan terkirim", {
                    description: "Terima kasih! Usulan kamu sudah kami terima dan akan segera diperiksa admin.",
                });
                kosongkanForm();
            },
        });
    }

    return {
        form,
        jenisOptions,
        kebutuhanOptions,
        // cek serupa
        serupa,
        adaSerupa,
        // mata kuliah
        butuhMataKuliah,
        // foto
        fotoError,
        fotoPreview,
        pilihFoto,
        hapusFoto,
        // aksi
        kosongkanForm,
        submit,
    };
}
