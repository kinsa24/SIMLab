<script setup lang="ts">
import { computed, ref } from "vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AlertCard from "@/Components/Card/AlertCard.vue";
import ConfirmDialog from "@/Components/Modal/ConfirmDialog.vue";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/Components/Select";
import { useFeedback, type OpsiKategoriFeedback, type OpsiRatingFeedback } from "./composables/useFeedback";
import SkalaKepuasan from "@/Components/Rating/SkalaKepuasan.vue";

const props = defineProps<{
    kategoriOptions: OpsiKategoriFeedback[];
    ratingOptions: OpsiRatingFeedback[];
}>();

const {
    form,
    ratingOptions,
    pertanyaanAktif,
    adaPertanyaan,
    adaKategori,
    kosongkanForm,
    submit,
} = useFeedback(props.kategoriOptions, props.ratingOptions);

const INPUT_CLASS =
    "mt-1.5 block w-full rounded-lg border border-input bg-muted px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-0";
const TEXTAREA_CLASS = `${INPUT_CLASS} resize-none`;

const konfirmasiBatal = ref(false);

// Isian lanjutan hanya tampil setelah layanan dipilih
const layananDipilih = computed(() => Boolean(form.feedback_kategori_id));

// Tombol kirim hanya aktif bila layanan punya pertanyaan & tidak sedang diproses.
const bisaKirim = computed(() => adaKategori.value && adaPertanyaan.value && !form.processing);

// Error per pertanyaan (kunci `jawaban.<index>.nilai` dari backend).
const errorJawaban = (index: number): string | undefined =>
    (form.errors as unknown as Record<string, string | undefined>)[`jawaban.${index}.nilai`];
</script>

<template>
    <!-- Kartu di tengah dengan lebar terbatas di semua ukuran layar -->
    <section class="mx-auto w-full max-w-xl min-w-0 space-y-5 rounded-xl border border-border bg-card p-4 sm:p-6">
        <AlertCard v-if="!adaKategori" variant="amber" rounded="xl" padding="p-3" class="text-xs">
            Pilihan layanan belum tersedia. Silakan coba lagi nanti.
        </AlertCard>

        <form novalidate class="w-full space-y-5" @submit.prevent="submit">
            <div class="w-full min-w-0">
                <InputLabel for="feedback_kategori_id" value="Layanan yang Dinilai" required />
                <Select v-model="form.feedback_kategori_id">
                    <SelectTrigger id="feedback_kategori_id" class="mt-1.5 !text-sm bg-muted dark:bg-muted">
                        <SelectValue placeholder="Pilih layanan" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem v-for="opt in kategoriOptions" :key="opt.value" :value="opt.value" class="text-sm">
                            {{ opt.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.feedback_kategori_id" />
            </div>

            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="-translate-y-1 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="-translate-y-1 opacity-0"
            >
                <div v-if="layananDipilih" class="space-y-5">
                    <AlertCard v-if="!adaPertanyaan" variant="amber" rounded="xl" padding="p-3" class="text-xs">
                        Belum ada pertanyaan untuk layanan ini. Silakan pilih layanan lain atau coba lagi nanti.
                    </AlertCard>

                    <!-- Daftar pertanyaan: tiap pertanyaan dijawab dengan skala 1–5 -->
                    <div v-else class="space-y-5">
                        <div v-for="(pertanyaan, index) in pertanyaanAktif" :key="pertanyaan.id" class="min-w-0">
                            <InputLabel :value="`${index + 1}. ${pertanyaan.pertanyaan}`" required />
                            <SkalaKepuasan
                                v-model="form.jawaban[pertanyaan.id]"
                                :options="ratingOptions"
                                :name="`jawaban_${pertanyaan.id}`"
                                :label="pertanyaan.pertanyaan"
                                class="mt-2"
                            />
                            <InputError :message="errorJawaban(index)" />
                        </div>

                        <InputError :message="form.errors.jawaban" />
                    </div>

                    <!-- Masukan & saran (opsional) -->
                    <div>
                        <InputLabel for="masukan" value="Masukan dan Saran (opsional)" />
                        <textarea
                            id="masukan"
                            v-model="form.masukan"
                            rows="5"
                            maxlength="2000"
                            placeholder="Tulis masukan dan saran Anda di sini..."
                            :class="TEXTAREA_CLASS"
                        />
                        <InputError :message="form.errors.masukan" />
                    </div>

                    <!-- Aksi: tetap di bawah form (tidak menempel di layar) -->
                    <div class="flex gap-2 border-t border-border pt-4 sm:justify-end">
                        <SecondaryButton type="button" class="shrink-0" :disabled="form.processing" @click="konfirmasiBatal = true">
                            Batal
                        </SecondaryButton>

                        <PrimaryButton
                            :disabled="!bisaKirim"
                            :show-icon="true"
                            class="flex-1 bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110 sm:flex-none"
                        >
                            {{ form.processing ? "Mengirim..." : "Kirim" }}
                        </PrimaryButton>
                    </div>
                </div>
            </Transition>
        </form>

        <ConfirmDialog
            v-model:open="konfirmasiBatal"
            title="Kosongkan form?"
            description="Isian yang belum dikirim akan dihapus."
            confirm-label="Ya, Kosongkan"
            cancel-label="Tidak"
            danger
            @confirm="kosongkanForm()"
        />
    </section>
</template>