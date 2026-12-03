<script setup lang="ts">
import { MessageSquareText } from "lucide-vue-next";
import { formatTanggal } from "@/utils/date";
import type { Feedback } from "@/types/models";
import type { OpsiRatingFeedback } from "./composables/useFeedback";

const props = defineProps<{
    feedbacks: Feedback[];
    ratingOptions: OpsiRatingFeedback[];
}>();

const labelRating = (rating: number) =>
    props.ratingOptions.find((opt) => opt.value === rating)?.label ?? String(rating);

/** Rata-rata jawaban satu kiriman; backend sudah mengirim `rata` bila ada. */
const rataItem = (item: Feedback): number | null => {
    if (typeof item.rata === "number") {
        return item.rata;
    }

    const nilai = (item.jawaban ?? []).map((jawaban) => jawaban.nilai);

    if (!nilai.length) {
        return null;
    }

    return nilai.reduce((jumlah, n) => jumlah + n, 0) / nilai.length;
};

const badgeClass = (rating: number) => {
    if (rating <= 2) {
        return "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
    }

    if (rating < 4) {
        return "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400";
    }

    return "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400";
};
</script>

<template>
    <section class="min-w-0 overflow-hidden rounded-xl border border-border bg-card">
        <div class="flex items-center gap-2.5 border-b border-border px-4 py-3.5 sm:px-5">
            <MessageSquareText class="size-4 text-muted-foreground" aria-hidden="true" />
            <h2 class="text-sm font-semibold text-foreground">Riwayat feedback saya</h2>
        </div>

        <!-- Empty state -->
        <div v-if="!feedbacks.length" class="flex flex-col items-center gap-1.5 px-5 py-10 text-center">
            <MessageSquareText class="h-8 w-8 text-muted-foreground" aria-hidden="true" />
            <p class="text-sm font-medium text-foreground">Belum ada feedback</p>
            <p class="text-xs text-muted-foreground">
                Feedback yang Anda kirim akan muncul di sini. Mulai dari form di atas.
            </p>
        </div>

        <!-- Daftar feedback (hanya lihat) -->
        <div v-else class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-border text-[13px] font-semibold text-foreground">
                        <th class="px-4 py-3 sm:px-5">Layanan</th>
                        <th class="w-40 px-4 py-3 sm:px-5">Rata-rata Kepuasan</th>
                        <th class="px-4 py-3 sm:px-5">Masukan & Saran</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-border text-muted-foreground">
                    <tr v-for="item in feedbacks" :key="item.id" class="align-top">
                        <td class="px-4 py-3 sm:px-5">
                            <span class="block font-medium text-foreground">{{ item.kategori?.nama ?? "-" }}</span>
                            <span class="mt-0.5 block text-[11px] text-muted-foreground">
                                Dikirim {{ formatTanggal(item.created_at) }}
                            </span>
                        </td>

                        <td class="px-4 py-3 sm:px-5">
                            <template v-if="rataItem(item) !== null">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs"
                                    :class="badgeClass(rataItem(item) as number)"
                                >
                                    {{ (rataItem(item) as number).toFixed(1).replace(".", ",") }}/5 ·
                                    {{ labelRating(Math.round(rataItem(item) as number)) }}
                                </span>
                            </template>
                            <span v-else class="text-xs text-muted-foreground">-</span>
                        </td>

                        <td class="px-4 py-3 whitespace-normal sm:px-5">{{ item.masukan || "-" }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>