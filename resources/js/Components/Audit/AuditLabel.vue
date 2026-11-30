<script setup lang="ts">
import { computed, toRef } from "vue";
import { useAudit } from "@/composables/useAudit";
import { formatTanggalWaktuPanjang } from "@/utils/date";

// Label jejak audit di bawah halaman/modal (rata kanan). Kata kerja mengikuti
// aksi terakhir: "Diinput oleh" untuk data baru, "Terakhir diubah oleh" untuk
// data yang disunting. Mode transaksi memakai kata kerja verifikasi.

/** Kata kerja label verifikasi per `keterangan` aksi. */
const KATA_KERJA: Record<string, string> = {
    disetujui: "Disetujui oleh",
    ditolak: "Ditolak oleh",
    dibatalkan: "Dibatalkan oleh",
    diserahkan: "Diserahkan oleh",
    "dikonfirmasi kembali": "Diterima oleh",
};

const props = withDefaults(
    defineProps<{
        /** Nama tabel modul, mis. "barangs" / "peminjamans". */
        tipe: string;
        /** Id baris yang sedang dibuka; kosong saat mode tambah. */
        id?: number | null;
        /** Transaksi: satu baris saja, kata kerja mengikuti aksi terakhir. */
        transaksi?: boolean;
        /**
         * Kata kerja untuk aksi pertama (keterangan "dibuat"), mis.
         * "Diunggah oleh". Kosong = "Diinput oleh".
         */
        awal?: string;
    }>(),
    {
        id: null,
        transaksi: false,
        awal: "",
    },
);

const { data } = useAudit(props.tipe, toRef(props, "id"));

// Mode transaksi menyembunyikan "Terakhir diubah": pada peminjaman baris itu
// hanya efek samping aksi verifikasi yang sama, bukan suntingan manual.
const ubah = computed(() => (props.transaksi ? null : data.value.ubah));
const verifikasi = computed(() => data.value.verifikasi);

const awalanUbah = computed(() =>
    ubah.value?.keterangan === "dibuat"
        ? props.awal || "Diinput oleh"
        : "Terakhir diubah oleh",
);

const awalanVerifikasi = computed(() => {
    if (!props.transaksi) return "Diverifikasi oleh";

    const keterangan = verifikasi.value?.keterangan ?? "";

    return KATA_KERJA[keterangan] ?? "Diverifikasi oleh";
});
</script>

<template>
    <div v-if="ubah || verifikasi" class="mt-4 space-y-2 text-right">
        <div v-if="ubah">
            <p class="text-xs leading-snug text-gray-500 dark:text-gray-400">
                {{ awalanUbah }} {{ ubah.nama }} ({{ ubah.role_label }})
            </p>
            <p class="text-xs leading-snug text-gray-400 dark:text-gray-500">
                {{ formatTanggalWaktuPanjang(ubah.waktu) }}
            </p>
        </div>

        <div v-if="verifikasi">
            <p class="text-xs leading-snug text-gray-500 dark:text-gray-400">
                {{ awalanVerifikasi }} {{ verifikasi.nama }} ({{ verifikasi.role_label }})
            </p>
            <p class="text-xs leading-snug text-gray-400 dark:text-gray-500">
                {{ formatTanggalWaktuPanjang(verifikasi.waktu) }}
            </p>
        </div>
    </div>
</template>