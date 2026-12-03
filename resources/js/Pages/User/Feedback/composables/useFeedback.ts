import { computed, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import { useUserRoute } from "@/composables/useUserRoute";

/** Satu pertanyaan milik kategori layanan terpilih. */
export interface OpsiPertanyaanFeedback {
    id: number;
    pertanyaan: string;
}

/** Opsi kategori layanan dari backend: label dinamis + daftar pertanyaan. */
export interface OpsiKategoriFeedback {
    value: number;
    label: string;
    pertanyaan: OpsiPertanyaanFeedback[];
}

/** Opsi tingkat kepuasan dari backend: [{ value: 1..5, label }]. */
export interface OpsiRatingFeedback {
    value: number;
    label: string;
}

/**
 * Logika halaman "Feedback" sisi pengguna: form penilaian kepuasan per
 * pertanyaan (skala 1–5) dan submit.
 *
 * Opsi kategori, pertanyaan, & skala datang dari backend sebagai props; tidak
 * ada label yang di-hardcode di sini.
 */
export function useFeedback(
    kategoriOptions: OpsiKategoriFeedback[],
    ratingOptions: OpsiRatingFeedback[],
) {
    const to = useUserRoute();

    const form = useForm({
        feedback_kategori_id: "" as number | "",
        masukan: "",
        // Kunci = id pertanyaan, nilai = 1..5 atau "" bila belum dijawab.
        jawaban: {} as Record<number, number | "">,
    });

    /** Pertanyaan milik kategori yang sedang dipilih. */
    const pertanyaanAktif = computed(() => {
        if (form.feedback_kategori_id === "") {
            return [];
        }

        return kategoriOptions.find((opt) => opt.value === form.feedback_kategori_id)?.pertanyaan ?? [];
    });

    /** Ada pertanyaan yang harus dijawab untuk kategori terpilih. */
    const adaPertanyaan = computed(() => pertanyaanAktif.value.length > 0);

    // Setiap kali kategori berganti, siapkan slot jawaban baru (kosong).
    watch(
        () => form.feedback_kategori_id,
        () => {
            form.jawaban = Object.fromEntries(
                pertanyaanAktif.value.map((pertanyaan) => [pertanyaan.id, ""]),
            ) as Record<number, number | "">;
        },
    );

    /** Ada pilihan layanan yang bisa dipilih (kategori dibuat admin). */
    const adaKategori = computed(() => kategoriOptions.length > 0);

    function kosongkanForm() {
        form.reset();
        form.clearErrors();
        form.jawaban = {};
    }

    function submit() {
        form.transform((data) => ({
            ...data,
            feedback_kategori_id: data.feedback_kategori_id === "" ? null : data.feedback_kategori_id,
            jawaban: Object.entries(data.jawaban).map(([id, nilai]) => ({
                feedback_pertanyaan_id: Number(id),
                nilai: nilai === "" ? null : nilai,
            })),
        })).post(to("feedback.store"), {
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
        pertanyaanAktif,
        adaPertanyaan,
        adaKategori,
        kosongkanForm,
        submit,
    };
}