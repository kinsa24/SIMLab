<script setup lang="ts">
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head } from "@inertiajs/vue3";
import PageHero from "@/Components/Hero/PageHero.vue";
import FormFeedback from "../FormFeedback.vue";
import RiwayatTable from "../RiwayatTable.vue";
import type { Feedback } from "@/types/models";
import type { OpsiKategoriFeedback, OpsiRatingFeedback } from "../composables/useFeedback";

defineProps<{
    feedbacks: Feedback[];
    kategoriOptions: OpsiKategoriFeedback[];
    ratingOptions: OpsiRatingFeedback[];
}>();
</script>

<template>
    <UserLayout>
        <Head title="Feedback" />

        <div class="font-sans space-y-6">
            <PageHero
                title="Feedback"
                subtitle="Bantu kami memperbaiki layanan laboratorium lewat penilaian dan saran Anda."
                variant="compact"
            />

            <FormFeedback :kategori-options="kategoriOptions" :rating-options="ratingOptions" />

            <!-- <RiwayatTable :feedbacks="feedbacks" :rating-options="ratingOptions" /> -->
        </div>
    </UserLayout>
</template>
