<script setup lang="ts">
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";
import { useLogin } from "./composables/useLogin";
import AuthHero from "@/Components/Hero/AuthHero.vue";
import LoginForm from "./LoginForm.vue";

useFlashToasts();

const { form, submit, captchaSrc, refreshCaptcha } = useLogin();

const page = usePage();
const suksesReset = computed(() => page.props.flash?.success ?? null);
</script>

<template>
    <Head title="Login" />

    <div class="relative flex min-h-[100dvh] w-full overflow-x-hidden bg-white lg:bg-[#EEF3FA]">
        <AuthHero />

        <!-- Sisi Kanan: Panel Login (bg putih, 35-40%) -->
        <div class="relative flex w-full flex-col bg-white px-6 py-10 sm:px-12 sm:py-12 lg:w-[440px] lg:shrink-0 lg:rounded-l-3xl lg:px-10 xl:w-[480px] xl:px-14">
            <div class="mx-auto my-auto w-full max-w-[22rem]">
                <!-- Logo (rata kiri) -->
                <LogoSimLab class="mb-6 h-auto w-[215px]" />

                <!-- Judul -->
                <p class="mb-1 text-left text-3xl sm:text-4xl font-medium leading-snug text-[#1E314E]">Log in.</p>

                <!-- Sambutan -->
                <p class="mb-8 text-left text-sm sm:text-base leading-snug text-[#aab0ba]">Masuk ke akun Anda</p>

                <div
                    v-if="suksesReset"
                    role="status"
                    class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs leading-relaxed text-emerald-700"
                >
                    {{ suksesReset }}
                </div>

                <LoginForm :form="form" :captcha-src="captchaSrc" :refresh-captcha="refreshCaptcha" @submit="submit" />
            </div>

            <p class="mx-auto mt-8 w-full max-w-[22rem] text-center text-xs text-gray-400">
                © 2026 SIM Lab. All rights reserved.
            </p>
        </div>
    </div>

    <Sonner />
</template>
