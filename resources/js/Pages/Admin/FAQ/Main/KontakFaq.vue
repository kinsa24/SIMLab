<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import InputError from "@/Components/Input/InputError.vue";
import PrimaryButton from "@/Components/Button/PrimaryButton.vue";

const props = defineProps<{
    nomor: string | null;
}>();

const form = useForm({
    faq_wa_nomor: props.nomor ?? "",
});

const simpan = () => {
    form.post(stafPath("/admin/faq/kontak"), { preserveScroll: true });
};
</script>

<template>
    <form
        class="max-w-2xl space-y-5 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-900"
        @submit.prevent="simpan"
    >
        <div>
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">Kontak FAQ</h2>
            <p class="mt-1 flex items-start gap-1 text-xs text-red-500 dark:text-red-400">
                <span class="leading-none">*</span>
                <span>
                    Nomor WhatsApp admin yang tampil di bagian kontak halaman FAQ publik. Kosongkan bila bagian kontak ingin disembunyikan.
                </span>
            </p>
        </div>

        <div>
            <label for="faq_wa_nomor" class="text-xs font-medium text-gray-700 dark:text-gray-300"> Nomor WhatsApp Admin </label>
            <input
                id="faq_wa_nomor"
                v-model="form.faq_wa_nomor"
                inputmode="tel"
                placeholder="Contoh: 0812-3456-7890"
                class="mt-1.5 block w-full rounded-lg border-gray-300 text-[13px] dark:border-gray-700 dark:bg-gray-950"
            />
            <InputError :message="form.errors.faq_wa_nomor" />
        </div>

        <div class="flex justify-end">
            <PrimaryButton :disabled="form.processing">
                {{ form.processing ? "Menyimpan..." : "Simpan" }}
            </PrimaryButton>
        </div>
    </form>
</template>
