<script setup lang="ts">
import Modal from "@/Components/Modal/Modal.vue";
import InputLabel from "@/Components/Select/InputLabel.vue";
import InputError from "@/Components/Input/InputError.vue";
import TextInput from "@/Components/Input/TextInput.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";
import SecondaryButton from "@/Components/Button/SecondaryButton.vue";
import Switch from "@/Components/Input/Switch.vue";
import FilterDropdown from "@/Components/Select/FilterDropdown.vue";
import AuditLabel from "@/Components/Audit/AuditLabel.vue";
import type { useFaq } from "../composables/useFaq";
import type { Faq } from "@/types/models";

defineProps<{
    open: boolean;
    editing: Faq | null;
    form: ReturnType<typeof useFaq>["faqForm"];
    kategoriOptions: { id: number; label: string }[];
}>();

const emit = defineEmits<{
    (e: "close"): void;
    (e: "submit"): void;
}>();
</script>

<template>
    <Modal :open="open" @close="emit('close')" max-width="max-w-xl">
        <h2 class="mb-4 text-base sm:text-lg font-semibold text-gray-900 dark:text-gray-100">
            {{ editing ? "Edit FAQ" : "Tambah FAQ" }}
        </h2>

        <form @submit.prevent="emit('submit')" class="space-y-4">
            <div>
                <InputLabel for="faq_kategori_id" value="Kategori" required />
                <FilterDropdown
                    id="faq_kategori_id"
                    v-model="form.faq_kategori_id"
                    :options="kategoriOptions"
                    placeholder="Pilih kategori"
                    class="mt-1.5 w-full text-[13px]"
                />
                <InputError :message="form.errors.faq_kategori_id" />
            </div>

            <div>
                <InputLabel for="pertanyaan" value="Pertanyaan" required />
                <TextInput
                    id="pertanyaan"
                    v-model="form.pertanyaan"
                    type="text"
                    class="mt-1.5 block w-full text-[13px]"
                    placeholder="Tulis pertanyaan..."
                />
                <InputError :message="form.errors.pertanyaan" />
            </div>

            <div>
                <InputLabel for="jawaban" value="Jawaban" required />
                <textarea
                    id="jawaban"
                    v-model="form.jawaban"
                    rows="5"
                    class="mt-1.5 block w-full rounded-md border-gray-300 text-[13px] shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                    placeholder="Tulis jawaban..."
                />
                <InputError :message="form.errors.jawaban" />
            </div>

            <div class="flex items-center justify-between gap-3">
                <InputLabel value="Status" />
                <div class="flex items-center gap-2">
                    <span class="text-[13px] text-gray-600 dark:text-gray-400">
                        {{ form.is_aktif ? "Aktif" : "Nonaktif" }}
                    </span>
                    <Switch v-model="form.is_aktif" />
                </div>
            </div>
            <InputError :message="form.errors.is_aktif" />

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton class="bg-gray-200 hover:!bg-red-500/10 hover:!text-red-600 dark:bg-gray-800 dark:hover:!bg-red-500/15 dark:hover:!text-red-400" @click="emit('close')"> Batal </SecondaryButton>
                <PrimaryButton
                    :disabled="form.processing"
                    :show-icon="true"
                    class="bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] !text-white transition hover:brightness-110"
                >
                    {{ form.processing ? "Menyimpan..." : "Simpan" }}
                </PrimaryButton>
            </div>
        </form>

        <AuditLabel tipe="faqs" :id="editing?.id" />
    </Modal>
</template>
