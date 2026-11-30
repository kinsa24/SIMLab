<script setup lang="ts">
/**
 * Kotak informasi statis bergaya catatan: garis aksen navy di kiri, latar abu
 * lembut, judul kecil, lalu satu paragraf pesan. Dipakai halaman Feedback
 * (papan panduan per layanan) dan Usulan Barang (keterangan menu).
 */
withDefaults(
    defineProps<{
        /** Judul kotak, mis. "Informasi". */
        judul: string;
        /** Isi pesan; baris baru dipertahankan. */
        pesan?: string | null;
        /** Teks pengganti bila pesan kosong; kosong = baris pesan tidak tampil. */
        kosong?: string;
    }>(),
    { pesan: null, kosong: "" },
);
</script>

<template>
    <div class="rounded-md border-l-4 border-[#13095f] bg-[#eae8e8] px-4 py-3">
        <h3 class="text-sm font-medium text-foreground">{{ judul }}</h3>

        <p v-if="pesan" class="mt-1 whitespace-pre-line text-sm leading-relaxed text-foreground">
            {{ pesan }}
        </p>
        <p v-else-if="kosong" class="mt-1 text-sm text-muted-foreground">{{ kosong }}</p>
    </div>
</template>