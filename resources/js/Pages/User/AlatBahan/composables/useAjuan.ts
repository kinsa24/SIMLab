import { computed, ref, shallowRef, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { parseDate, today as calToday, getLocalTimeZone, type DateValue } from "@internationalized/date";
import type { DateRange } from "reka-ui";
import { useKeranjang } from "./useKeranjang";
import { useUserRoute } from "@/composables/useUserRoute";
import { flashFailed } from "@/lib/flash";

export const MAX_WORDS = 50;
export const MAX_FILE_MB = 2;

/**
 * Logika halaman "Ajukan Peminjaman": keranjang, tanggal, keperluan, dan file
 * pendukung (opsional, khusus penelitian & workshop). Keranjang tetap dipakai
 * bersama halaman katalog lewat `useKeranjang`.
 *
 * Tanggal dipilih lewat kalender (komponen PilihTanggal), jadi tidak ada lagi
 * logika ketik per segmen hari/bulan/tahun di sini.
 */
export function useAjuan() {
    const { items, hapus, pulihkan, ubahJumlah, kosongkan } = useKeranjang();
    const to = useUserRoute();

    const today = () => calToday(getLocalTimeZone()).toString();
    const minDate = calToday(getLocalTimeZone());

    const form = useForm({
        tujuan: "praktikum" as "praktikum" | "penelitian" | "workshop" | "",
        tanggal_pinjam: today(),
        tanggal_rencana_kembali: today(),
        catatan: "",
        file_pendukung: null as File | null,
        items: [] as { barang_id: number; jumlah: number }[],
    });

    // range untuk kalender, disinkronkan satu arah ke form.
    // shallowRef: objek tanggal jangan dibongkar jadi reactive (menghindari error tipe DateValue).
    const range = shallowRef<DateRange>({
        start: parseDate(form.tanggal_pinjam),
        end: parseDate(form.tanggal_rencana_kembali),
    });

    // sinkronkan range -> form
    watch(
        range,
        (val) => {
            if (val.start) {
                form.tanggal_pinjam = val.start.toString();
            }

            form.tanggal_rencana_kembali = val.end ? val.end.toString() : "";
        },
        { deep: true },
    );

    // Dipanggil saat tanggal dipilih dari kalender (PilihTanggal).
    function onRangeUpdate(val: DateRange | null) {
        if (!val?.start) return;

        let { start, end } = val;

        // Jaga batas maksimal penelitian walau rentang yang dipilih melewati 3 bulan.
        if (end && form.tujuan === "penelitian") {
            const batasAkhir = start.add({ months: 3 });

            if (end.toString() > batasAkhir.toString()) {
                end = batasAkhir;
            }
        }

        range.value = { start, end };
        form.clearErrors("tanggal_pinjam", "tanggal_rencana_kembali");
    }

    // reset tanggal kembali otomatis saat tujuan diganti (batas maksimal berubah)
    watch(
        () => form.tujuan,
        () => {
            const start = range.value.start;
            range.value = {
                start,
                end: form.tujuan === "praktikum" ? start : undefined,
            };
            form.clearErrors("tanggal_pinjam", "tanggal_rencana_kembali");

            // File pendukung hanya untuk penelitian & workshop.
            if (form.tujuan !== "penelitian" && form.tujuan !== "workshop") {
                form.file_pendukung = null;
                fileError.value = null;
            }
        },
    );

    // praktikum hanya 1 hari: tanggal kembali selalu mengikuti tanggal pinjam
    watch(
        () => range.value.start,
        (start) => {
            if (!start || form.tujuan !== "praktikum") return;

            if (!range.value.end || range.value.end.toString() !== start.toString()) {
                range.value = { start, end: start };
            }
        },
    );

    // batas maksimal dihitung presisi kalender (bukan hitung hari fixed)
    // tanggal sebelum hari ini sudah ditangani :min-value (data-disabled -> abu-abu, tetap terlihat)
    const isDateUnavailable = (date: DateValue) => {
        // Praktikum sehari; workshop tanpa batas maksimal.
        if (form.tujuan === "praktikum" || form.tujuan === "workshop") return false;

        const start = range.value.start;
        if (!start) return false;

        return date.toString() > start.add({ months: 3 }).toString();
    };

    /* ── File pendukung (opsional) ── */
    const fileError = ref<string | null>(null);

    /** File pendukung hanya relevan untuk penelitian & workshop. */
    const butuhFilePendukung = computed(() => form.tujuan === "penelitian" || form.tujuan === "workshop");

    const namaFile = computed(() => form.file_pendukung?.name ?? null);

    function pilihFile(e: Event) {
        const input = e.target as HTMLInputElement;
        const file = input.files?.[0] ?? null;
        fileError.value = null;

        if (!file) {
            form.file_pendukung = null;
            return;
        }

        if (file.type !== "application/pdf") {
            fileError.value = "File pendukung harus berformat PDF.";
            form.file_pendukung = null;
            input.value = "";
            return;
        }

        if (file.size > MAX_FILE_MB * 1024 * 1024) {
            fileError.value = `Ukuran file pendukung maksimal ${MAX_FILE_MB} MB.`;
            form.file_pendukung = null;
            input.value = "";
            return;
        }

        form.file_pendukung = file;
    }

    function hapusFile(input?: HTMLInputElement | null) {
        form.file_pendukung = null;
        fileError.value = null;

        if (input) input.value = "";
    }

    /* ── Catatan (batas kata) ── */
    const wordCount = computed(() => {
        const trimmed = (form.catatan ?? "").trim();
        if (!trimmed) return 0;
        return trimmed.split(/\s+/).filter(Boolean).length;
    });

    function limitWords(e: Event) {
        const target = e.target as HTMLTextAreaElement;
        const words = target.value.trim().split(/\s+/).filter(Boolean);
        if (words.length > MAX_WORDS) {
            target.value = words.slice(0, MAX_WORDS).join(" ");
            form.catatan = target.value;
        }
    }

    const itemsError = computed(() => (form.errors as Record<string, string>)["items"]);

    /* ── Validasi tanggal sebelum kirim ── */
    // Backend tetap memvalidasi ulang (PeminjamanService::cekBatasTanggal);
    // ini hanya supaya pesan muncul langsung di form.
    function tanggalValid(): boolean {
        form.clearErrors("tanggal_pinjam", "tanggal_rencana_kembali");

        const start = range.value.start;
        const end = range.value.end;

        if (!start) {
            form.setError("tanggal_pinjam", "Pilih tanggal peminjaman.");
            return false;
        }

        if (start.toString() < minDate.toString()) {
            form.setError("tanggal_pinjam", "Tanggal peminjaman tidak boleh sebelum hari ini.");
            return false;
        }

        if (form.tujuan !== "praktikum") {
            if (!end) {
                form.setError("tanggal_rencana_kembali", "Pilih tanggal kembali.");
                return false;
            }

            if (end.toString() < start.toString()) {
                form.setError("tanggal_rencana_kembali", "Tanggal kembali tidak boleh sebelum tanggal peminjaman.");
                return false;
            }

            // Batas 3 bulan hanya berlaku untuk penelitian; workshop tanpa batas.
            if (form.tujuan === "penelitian" && end.toString() > start.add({ months: 3 }).toString()) {
                form.setError("tanggal_rencana_kembali", "Peminjaman penelitian maksimal 3 bulan.");
                return false;
            }
        }

        form.tanggal_pinjam = start.toString();
        form.tanggal_rencana_kembali = form.tujuan === "praktikum" || !end ? start.toString() : end.toString();

        return true;
    }

    /* ── Submit ── */
    const submit = () => {
        if (!tanggalValid()) {
            return;
        }

        if (form.tujuan === "praktikum") {
            form.tanggal_rencana_kembali = form.tanggal_pinjam;
            form.file_pendukung = null;
        }

        form.items = items.value.map((i) => ({
            barang_id: i.barang_id,
            jumlah: i.jumlah,
        }));

        form.post(to("peminjaman.store"), {
            onSuccess: (page) => {
                if (flashFailed(page)) {
                    return;
                }

                kosongkan();
            },
        });
    };

    return {
        // keranjang
        items,
        hapus,
        pulihkan,
        ubahJumlah,
        kosongkan,
        // form & tanggal
        form,
        range,
        minDate,
        isDateUnavailable,
        onRangeUpdate,
        // file pendukung
        butuhFilePendukung,
        namaFile,
        fileError,
        pilihFile,
        hapusFile,
        // catatan
        wordCount,
        limitWords,
        itemsError,
        // aksi
        submit,
    };
}
