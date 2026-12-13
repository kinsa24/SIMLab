<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman Peminjaman › Riwayat (`Admin/Peminjaman/Riwayat/Riwayat.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-breadcrumb />

        <SkeletonTableCard
            :rows="10"
            :columns="[
                { width: '6%', align: 'left', bar: 'h-3 w-5' },
                { width: '28%', align: 'left' },
                { width: '16%', align: 'left', bar: 'h-3 w-12' },
                { width: '22%', align: 'left' },
                { width: '18%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '10%', align: 'right', bar: 'ml-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg xl:max-w-[430px]']"
        />
    </div>
</template>
