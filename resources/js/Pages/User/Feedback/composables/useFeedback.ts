import { computed } from "vue";
import { useForm } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import { useUserRoute } from "@/composables/useUserRoute";

/** Opsi kategori layanan dari backend: label dinamis + pesan panduan opsional. */
export interface OpsiKategoriFeedback {
    value: number;
    label: string;
    pesan: string | null;
}

/** Opsi tingkat kepuasan dari backend: [{ value: 1..5, label }]. */
export interface OpsiRatingFeedback {
    value: number;
    label: string;
}

/**
 * Pesan umum yang tampil di kotak panduan bila kategori terpilih belum punya
 * pesan khusus dari admin. Tidak menyebut "kategori" dan tidak mengandaikan
 * pilihan apa pun — umum namun konkret soal pelayanan laboratorium.
 */
export const PESAN_UMUM =
    "Sampaikan penilaian dan saran Anda setelah menggunakan layanan laboratorium. Tulis dengan jujur — setiap masukan kami pakai untuk memperbaiki kualitas pelayanan ke depan.";

/**
 * Logika halaman "Feedback" sisi pengguna: form penilaian kepuasan layanan,
 * pesan panduan yang mengikuti pilihan, dan submit.
 *
 * Opsi kategori & rating datang dari backend sebagai props; tidak ada label
 * yang di-hardcode di sini.
 */
export function useFeedback(
    kategoriOptions: OpsiKategoriFeedback[],
    ratingOptions: OpsiRatingFeedback[],
) {
    const to = useUserRoute();

    const form = useForm({
        feedback_kategori_id: "" as number | "",
        rating: "" as number | "",
        masukan: "",
    });

    /**
     * Isi kotak panduan:
     * - belum ada pilihan -> kosong (kotak tetap ada, hanya belum berisi);
     * - kategori punya pesan -> pesan kategori (arahan admin);
     * - kategori tanpa pesan -> pesan umum.
     */
    const pesanPanduan = computed(() => {
        if (form.feedback_kategori_id === "") {
            return "";
        }

        const kategori = kategoriOptions.find((opt) => opt.value === form.feedback_kategori_id);

        return kategori?.pesan?.trim() ? kategori.pesan : PESAN_UMUM;
    });

    /** Ada pilihan layanan yang bisa dipilih (kategori dibuat admin). */
    const adaKategori = computed(() => kategoriOptions.length > 0);

    function kosongkanForm() {
        form.reset();
        form.clearErrors();
    }

    function submit() {
        form.post(to("feedback.store"), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success("Feedback terkirim");
                kosongkanForm();
            },
        });
    }

    return {
        form,
        ratingOptions,
        pesanPanduan,
        adaKategori,
        kosongkanForm,
        submit,
    };
}
