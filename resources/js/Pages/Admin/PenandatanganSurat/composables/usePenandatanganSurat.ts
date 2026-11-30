import { computed, ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import type { JenisSuratPenandatangan, PenandatanganSlot } from "@/types/models";

export type { JenisSuratPenandatangan, PenandatanganSlot };

interface SlotForm {
    tipe: string;
    nama: string;
    nip: string;
    jabatan: string;
    alamat: string;
}

interface PenandatanganSuratForm {
    jenis_surat: string;
    slots: SlotForm[];
}

const toSlotForm = (slot: PenandatanganSlot): SlotForm => ({
    tipe: slot.tipe,
    nama: slot.nama ?? "",
    nip: slot.nip ?? "",
    jabatan: slot.jabatan ?? "",
    alamat: slot.alamat ?? "",
});

/**
 * State halaman Master Data > Penandatangan Surat.
 *
 * Semua jenis surat sudah dikirim backend, jadi pergantian dropdown cukup
 * mengganti daftar kartu tanpa reload halaman.
 */
export function usePenandatanganSurat(jenisSurat: JenisSuratPenandatangan[]) {
    const daftar = ref<JenisSuratPenandatangan[]>(jenisSurat);
    const pertama = daftar.value[0];

    const form = useForm<PenandatanganSuratForm>({
        jenis_surat: pertama?.value ?? "",
        slots: (pertama?.slots ?? []).map(toSlotForm),
    });

    const selected = computed(
        () => daftar.value.find((item) => item.value === form.jenis_surat) ?? daftar.value[0],
    );

    const jenisOptions = computed(() =>
        daftar.value.map((item) => ({ id: item.value, label: item.label })),
    );

    const selectJenis = (value: string | number) => {
        const jenis = daftar.value.find((item) => item.value === String(value));

        if (!jenis) {
            return;
        }

        form.jenis_surat = jenis.value;
        form.slots = jenis.slots.map(toSlotForm);
        form.clearErrors();
    };

    const submit = () => {
        form.put(stafPath("/penandatangan-surat"), {
            preserveScroll: true,
        });
    };

    return {
        form,
        selected,
        jenisOptions,
        selectJenis,
        submit,
    };
}
