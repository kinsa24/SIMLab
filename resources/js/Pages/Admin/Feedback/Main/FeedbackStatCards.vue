<script setup lang="ts">
import { computed } from "vue";
import { AlertTriangle, MessageSquareText, Star, ThumbsUp } from "lucide-vue-next";
import StatCard from "@/Components/Card/StatCard.vue";
import type { FeedbackStatistik } from "@/types/models";
import { perluPerhatian } from "./kepuasan";

const props = defineProps<{
    statistik: FeedbackStatistik;
}>();

/** Angka desimal gaya Indonesia: 4,3 */
const desimal = (nilai: number) => nilai.toFixed(1).replace(".", ",");

const rataRata = computed(() => (props.statistik.rata === null ? "-" : `${desimal(props.statistik.rata)} / 5`));

const kategoriTerendah = computed(() => props.statistik.kategori_terendah);

const namaTerendah = computed(() => kategoriTerendah.value?.nama ?? "Belum ada data");

const captionTerendah = computed(() => (kategoriTerendah.value ? `Rata-rata ${desimal(kategoriTerendah.value.rata)} / 5` : ""));

/** Merah hanya bila kategori terendah benar-benar di bawah ambang; selain itu netral. */
const kartuTerendahMerah = computed(() => !!kategoriTerendah.value && perluPerhatian(kategoriTerendah.value.rata));
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total Feedback" :value="statistik.total" :icon="MessageSquareText" tone="blue" />

        <StatCard label="Rata-rata Kepuasan" :value="rataRata" :icon="Star" tone="amber" />

        <StatCard
            label="Feedback Puas"
            :value="statistik.puas"
            :icon="ThumbsUp"
            tone="green"
            :caption="`${statistik.puas_persen}% dari total feedback`"
        />

        <StatCard
            label="Kategori Terendah"
            :value="namaTerendah"
            :value-lines="2"
            :icon="AlertTriangle"
            :tone="kartuTerendahMerah ? 'red' : 'indigo'"
            :caption="captionTerendah"
        />
    </div>
</template>
