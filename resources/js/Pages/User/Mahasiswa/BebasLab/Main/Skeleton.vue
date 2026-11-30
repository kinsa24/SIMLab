<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";

/**
 * Skeleton halaman Bebas Lab (`User/Mahasiswa/BebasLab/Main/index.vue`):
 * kolom sempit di tengah, label kecil + satu blok status tanpa kartu
 * (ikon bulat, judul, deskripsi, tombol aksi) mengikuti StatusIdle.
 */
</script>

<template>
    <div class="flex justify-center" aria-hidden="true">
        <div class="w-full max-w-md space-y-6">
            <Skeleton class="mx-auto h-3 w-32" />

            <div class="flex w-full flex-col items-center text-center">
                <Skeleton class="size-16 rounded-full" />
                <Skeleton class="mt-4 h-5 w-60 max-w-full" />
                <Skeleton class="mt-2 h-3 w-72 max-w-full" />
                <Skeleton class="mt-6 h-9 w-full rounded-lg sm:w-32" />
            </div>
        </div>
    </div>
</template>