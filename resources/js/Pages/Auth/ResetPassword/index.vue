<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";
import InputError from "@/Components/Input/InputError.vue";
import AuthHero from "@/Components/Hero/AuthHero.vue";

useFlashToasts();

const form = useForm({
    password: "",
    password_confirmation: "",
});

const showPassword = ref(false);
const showKonfirmasi = ref(false);

const submit = (): void => {
    form.post("/password-baru", { preserveScroll: true });
};
</script>

<template>
    <Head title="Password Baru" />

    <div class="relative flex min-h-[100dvh] w-full overflow-x-hidden bg-white lg:bg-[#EEF3FA]">
        <AuthHero />

        <div class="relative flex w-full flex-col bg-white px-6 py-10 sm:px-12 sm:py-12 lg:w-[440px] lg:shrink-0 lg:rounded-l-3xl lg:px-10 xl:w-[480px] xl:px-14">
            <div class="mx-auto my-auto w-full max-w-[22rem]">
                <LogoSimLab class="mb-6 h-auto w-[215px]" />

                <p class="mb-1 text-left text-3xl font-medium leading-snug text-[#1E314E] sm:text-4xl">Password Baru.</p>
                <p class="mb-8 text-left text-sm leading-snug text-[#aab0ba] sm:text-base">
                    Buat password baru untuk akun Anda.
                </p>

                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-medium text-gray-600">Password Baru</label>
                        <div class="relative">
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                autofocus
                                placeholder="Masukkan password baru"
                                class="block w-full rounded-md border bg-white py-3 pl-4 pr-16 text-[13px] text-gray-800 placeholder-gray-400 focus:outline-none"
                                :class="form.errors.password ? 'border-red-400 focus:border-red-500' : 'border-gray-300 focus:border-[#395D93]'"
                            />
                            <button
                                type="button"
                                class="absolute right-0 top-0 flex h-full items-center pr-4 text-xs font-medium text-gray-500 hover:text-gray-700"
                                @click="showPassword = !showPassword"
                            >
                                {{ showPassword ? "Sembunyikan" : "Lihat" }}
                            </button>
                        </div>
                        <InputError :message="form.errors.password" class="mt-1.5" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-gray-600">
                            Konfirmasi Password
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showKonfirmasi ? 'text' : 'password'"
                                autocomplete="new-password"
                                placeholder="Ulangi password baru"
                                class="block w-full rounded-md border bg-white py-3 pl-4 pr-16 text-[13px] text-gray-800 placeholder-gray-400 focus:outline-none"
                                :class="form.errors.password_confirmation ? 'border-red-400 focus:border-red-500' : 'border-gray-300 focus:border-[#395D93]'"
                            />
                            <button
                                type="button"
                                class="absolute right-0 top-0 flex h-full items-center pr-4 text-xs font-medium text-gray-500 hover:text-gray-700"
                                @click="showKonfirmasi = !showKonfirmasi"
                            >
                                {{ showKonfirmasi ? "Sembunyikan" : "Lihat" }}
                            </button>
                        </div>
                        <InputError :message="form.errors.password_confirmation" class="mt-1.5" />
                    </div>

                    <p class="text-[11px] leading-relaxed text-gray-500">
                        Minimal 8 karakter, mengandung huruf besar, huruf kecil, dan angka.
                    </p>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#2C4768] px-5 py-3 text-lg font-medium text-white transition duration-200 hover:bg-[#16253C] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? "Menyimpan..." : "Simpan Password" }}
                    </button>

                    <p class="text-center text-xs text-gray-500 sm:text-sm">
                        <Link href="/login" class="font-medium text-indigo-600 hover:text-indigo-500">Kembali ke Log in</Link>
                    </p>
                </form>
            </div>

            <p class="mx-auto mt-8 w-full max-w-[22rem] text-center text-xs text-gray-400">
                © 2026 SIM Lab. All rights reserved.
            </p>
        </div>
    </div>

    <Sonner />
</template>
