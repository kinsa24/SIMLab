<script setup lang="ts">
import Modal from "@/Components/Modal/Modal.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import { formatTanggalWaktu } from "@/utils/date";
import type { Feedback } from "@/types/models";

const props = defineProps<{
    open: boolean;
    feedback: Feedback | null;
    ratingOptions: { value: number; label: string }[];
}>();

const emit = defineEmits<{
    (e: "close"): void;
}>();

const labelRating = (nilai: number) => props.ratingOptions.find((opt) => opt.value === nilai)?.label ?? String(nilai);

const badgeClass = (nilai: number) => {
    if (nilai <= 2) {
        return "bg-red-500/10 text-red-600 dark:bg-red-500/15 dark:text-red-400";
    }

    if (nilai < 4) {
        return "bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400";
    }

    return "bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400";
};

const desimal = (nilai: number | null | undefined) => (nilai === null || nilai === undefined ? "-" : nilai.toFixed(1).replace(".", ","));
</script>

<template>
    <Modal :open="open" @close="emit('close')">
        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 sm:text-lg">Detail Feedback</h2>

        <div v-if="feedback" class="mt-4 space-y-4">
            <!-- Meta pengirim -->
            <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-muted-foreground">Pengirim</dt>
                    <dd class="font-medium text-foreground">{{ feedback.user?.nama_lengkap ?? "-" }}</dd>
                    <dd class="text-xs text-muted-foreground">
                        {{ feedback.user?.identifier ?? "-" }} · {{ feedback.user?.role === "dosen" ? "Dosen" : feedback.user?.role === "mahasiswa" ? "Mahasiswa" : "-" }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted-foreground">Layanan</dt>
                    <dd class="font-medium text-foreground">{{ feedback.kategori?.nama ?? "-" }}</dd>
                    <dd class="text-xs text-muted-foreground">{{ formatTanggalWaktu(feedback.created_at) }}</dd>
                </div>
            </dl>

            <!-- Rincian jawaban per pertanyaan -->
            <div>
                <h3 class="text-sm font-semibold text-foreground">Jawaban Pertanyaan</h3>

                <div v-if="!feedback.jawaban?.length" class="mt-2 text-xs text-muted-foreground">Belum ada jawaban pertanyaan.</div>

                <ul v-else class="mt-2 divide-y divide-border rounded-lg border border-border">
                    <li v-for="(jawaban, index) in feedback.jawaban" :key="jawaban.id" class="flex items-start gap-3 px-3 py-2.5">
                        <span class="min-w-0 flex-1 text-sm text-foreground">{{ index + 1 }}. {{ jawaban.pertanyaan }}</span>
                        <span class="shrink-0 rounded-lg px-2 py-1 text-xs" :class="badgeClass(jawaban.nilai)">
                            {{ jawaban.nilai }}/5 · {{ labelRating(jawaban.nilai) }}
                        </span>
                    </li>
                </ul>
            </div>

            <!-- Rata-rata & masukan -->
            <div class="grid grid-cols-1 gap-3 rounded-lg bg-muted px-3 py-2.5 text-sm sm:grid-cols-[auto_1fr] sm:items-start sm:gap-4">
                <div>
                    <p class="text-xs text-muted-foreground">Rata-rata</p>
                    <p class="font-semibold text-foreground">{{ desimal(feedback.rata) }} / 5</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Masukan & Saran</p>
                    <p class="whitespace-pre-line text-foreground">{{ feedback.masukan || "-" }}</p>
                </div>
            </div>
        </div>

        <div class="mt-5 flex justify-end">
            <SecondaryButton @click="emit('close')">Tutup</SecondaryButton>
        </div>
    </Modal>
</template>