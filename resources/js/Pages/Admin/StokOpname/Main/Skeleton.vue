<script setup lang="ts">
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";
import SkeletonTableCard from "@/Components/Skeleton/SkeletonTableCard.vue";

/** Skeleton halaman daftar identitas Stok Opname (`Admin/StokOpname/Main/index.vue`). */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" with-actions />

        <SkeletonTableCard
            :rows="10"
            :columns="[
                { width: '56px', align: 'center', bar: 'mx-auto h-3 w-5' },
                { width: '34%' },
                { width: '15%', align: 'center', bar: 'mx-auto h-3 w-8' },
                { width: '24%' },
                { width: '15%', align: 'center', bar: 'mx-auto h-5 w-16 rounded-lg' },
                { width: '88px', align: 'center', bar: 'mx-auto h-7 w-9 rounded-md' },
            ]"
            :filters="['w-full rounded-lg xl:max-w-[430px]']"
        />
    </div>
</template>
