<script setup lang="ts">
import Skeleton from "@/Components/Skeleton/Skeleton.vue";
import SkeletonPageHero from "@/Components/Skeleton/SkeletonPageHero.vue";

/**
 * Skeleton halaman Feedback user (`User/Feedback/Main/index.vue`).
 *
 * FormFeedback hanya menampilkan pilihan layanan pada kondisi awal; blok
 * pertanyaan, rating, dan masukan baru muncul setelah layanan dipilih.
 */
</script>

<template>
    <div class="font-sans space-y-6" aria-hidden="true">
        <SkeletonPageHero variant="compact" />

        <!-- Kartu form: FormFeedback.vue (kondisi awal) -->
        <section class="mx-auto w-full max-w-xl min-w-0 space-y-5 rounded-xl border border-border bg-card p-4 sm:p-6">
            <form class="w-full space-y-5">
                <div class="w-full min-w-0">
                    <Skeleton class="h-2.5 w-32" />
                    <Skeleton class="mt-1.5 h-10 w-full rounded-lg" />
                </div>
            </form>
        </section>
    </div>
</template>
