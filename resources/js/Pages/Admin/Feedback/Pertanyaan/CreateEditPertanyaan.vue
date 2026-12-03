<script setup lang="ts">
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import type { useFeedbackPertanyaan } from "./composables/useFeedbackPertanyaan";
import type { FeedbackPertanyaan } from "@/types/models";

defineProps<{
    open: boolean;
    editing: FeedbackPertanyaan | null;
    form: ReturnType<typeof useFeedbackPertanyaan>["form"];
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();
</script>

<template>
    <Modal :open="open" @close="emit('close')">
        <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-gray-100 sm:text-lg">
            {{ editing ? "Edit Pertanyaan" : "Tambah Pertanyaan" }}
        </h2>

        <form @submit.prevent="emit('submit')" class="space-y-4">
            <div>
                <InputLabel for="pertanyaan" value="Pertanyaan" required />
                <textarea
                    id="pertanyaan"
                    v-model="form.pertanyaan"
                    rows="3"
                    maxlength="255"
                    class="mt-1.5 block w-full resize-none rounded-lg border border-input bg-muted px-3 py-2 text-sm text-foreground transition-colors placeholder:text-muted-foreground focus:border-primary focus:outline-none focus:ring-0"
                    placeholder="Contoh: Bagaimana keramahan petugas laboratorium?"
                />
                <p class="mt-1 text-xs text-muted-foreground">
                    Pertanyaan ini dijawab pengguna dengan skala Sangat Puas sampai Sangat Tidak Puas.
                </p>
                <InputError :message="form.errors.pertanyaan" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton
                    class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400"
                    @click="emit('close')"
                >
                    Batal
                </SecondaryButton>
                <PrimaryButton
                    :disabled="form.processing"
                    :show-icon="true"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                >
                    {{ form.processing ? "Menyimpan..." : "Simpan" }}
                </PrimaryButton>
            </div>
        </form>

        <AuditLabel tipe="feedback_pertanyaans" :id="editing?.id" />
    </Modal>
</template>