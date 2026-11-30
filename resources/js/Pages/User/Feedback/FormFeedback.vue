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
import InfoBox from "@/Components/Card/InfoBox.vue";
import StarRating from "@/Components/Rating/StarRating.vue";

const props = defineProps<{
    kategoriOptions: OpsiKategoriFeedback[];
    ratingOptions: OpsiRatingFeedback[];
}>();

const { form, ratingOptions, pesanPanduan, adaKategori, kosongkanForm, submit } = useFeedback(props.kategoriOptions, props.ratingOptions);

const INPUT_CLASS =
    "mt-1.5 block w-full rounded-lg border border-input bg-muted px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-0";
const TEXTAREA_CLASS = `${INPUT_CLASS} resize-none`;

const konfirmasiBatal = ref(false);

// Isian lanjutan hanya tampil setelah layanan dipilih
const layananDipilih = computed(() => Boolean(form.feedback_kategori_id));

// Nama layanan untuk judul papan informasi
const namaLayanan = computed(() => props.kategoriOptions.find((opt) => opt.value === form.feedback_kategori_id)?.label ?? "layanan");
</script>

<template>
    <!-- Desktop: kartu di tengah dengan lebar terbatas. Mobile: tetap seperti semula -->
    <section class="min-w-0 space-y-5 sm:mx-auto sm:w-full sm:max-w-xl sm:rounded-xl sm:border sm:border-border sm:bg-card sm:p-6">
        <AlertCard v-if="!adaKategori" variant="amber" rounded="xl" padding="p-3" class="text-xs">
            Pilihan layanan belum tersedia. Silakan coba lagi nanti.
        </AlertCard>

        <form novalidate class="w-full space-y-5" @submit.prevent="submit">
            <div class="w-full min-w-0">
                <InputLabel for="feedback_kategori_id" value="Layanan yang Dinilai" required />
                <Select v-model="form.feedback_kategori_id">
                    <SelectTrigger id="feedback_kategori_id" class="mt-1.5 w-full !text-sm bg-muted dark:bg-muted">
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
                    <!-- Papan informasi: mengikuti layanan yang dipilih -->
                    <InfoBox
                        :judul="namaLayanan"
                        :pesan="pesanPanduan"
                        kosong="Belum ada informasi untuk layanan ini."
                    />

                    <!-- Tingkat kepuasan 1–5 (bintang) -->
                    <div class="min-w-0">
                        <InputLabel value="Bagaimana tingkat kepuasan Anda?" class="text-center text-[14px]" />
                        <StarRating v-model="form.rating" :options="ratingOptions" name="rating" label="Rating" class="mt-1.5" />
                        <InputError :message="form.errors.rating" />
                    </div>

                    <!-- Masukan & saran -->
                    <div>
                        <InputLabel for="masukan" value="Sampaikan Masukan dan Saran Anda" required />
                        <textarea
                            id="masukan"
                            v-model="form.masukan"
                            rows="5"
                            maxlength="2000"
                            placeholder="Tulis masukkan dan saran Anda di sini..."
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
                            :disabled="form.processing || !adaKategori"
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
