<script setup lang="ts">
import InputError from "@/Components/Input/InputError.vue";

defineProps<{
    modelValue: string;
    src: string;
    error?: string;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: string): void;
    (e: "refresh"): void;
}>();
</script>

<template>
    <div>
        <div
            class="flex w-full items-stretch overflow-hidden rounded-md border border-gray-300 bg-white transition focus-within:border-[#395D93]"
        >
            <!-- Input -->
            <input
                :value="modelValue"
                type="text"
                name="verification_code_field"
                autocomplete="off"
                autocapitalize="off"
                autocorrect="off"
                spellcheck="false"
                inputmode="text"
                enterkeyhint="done"
                data-lpignore="true"
                data-1p-ignore="true"
                data-form-type="other"
                placeholder="Masukkan kode"
                class="min-w-0 flex-1 border-0 bg-transparent py-3 pl-4 pr-2 text-[14px] text-gray-800 placeholder-gray-400 focus:outline-none"
                @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
            />

            <!-- Tombol refresh -->
            <button
                type="button"
                aria-label="Muat ulang captcha"
                class="flex items-center border-l border-gray-300 px-2.5 text-gray-500 transition hover:text-gray-800"
                @click="emit('refresh')"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"
                    />
                </svg>
            </button>

            <!-- Gambar captcha -->
            <img
                :src="src"
                alt="Captcha"
                title="Klik untuk memuat ulang"
                class="w-32 shrink-0 cursor-pointer border-l border-gray-300 sm:w-40"
                @click="emit('refresh')"
            />
        </div>

        <InputError :message="error" />
    </div>
</template>
