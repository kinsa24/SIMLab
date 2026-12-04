<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import LogoSimLab from "@/Components/Icons/LogoSimLab.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";
import { useRegister } from "./composables/useRegister";
import AuthHero from "@/Components/Hero/AuthHero.vue";
import RegisterForm from "./RegisterForm.vue";

const props = defineProps<{
    prodis: Record<string, string>;
    jurusan: string;
}>();

useFlashToasts();

const { form, submit, captchaSrc, refreshCaptcha } = useRegister();
</script>

<template>
    <Head title="Register" />

    <div class="relative flex min-h-[100dvh] w-full overflow-x-hidden bg-white lg:bg-[#EEF3FA]">
        <AuthHero />

        <!-- Sisi Kanan: Panel Register (bg putih) -->
        <div class="relative flex w-full flex-col bg-white px-6 py-10 sm:px-12 sm:py-12 lg:w-[440px] lg:shrink-0 lg:rounded-l-3xl lg:px-10 xl:w-[480px] xl:px-14">
            <div class="mx-auto my-auto w-full max-w-[22rem]">
                <!-- Logo (rata kiri) -->
                <LogoSimLab class="mb-6 h-auto w-[215px]" />

                <!-- Judul -->
                <p class="mb-8 text-left text-3xl sm:text-4xl font-medium leading-snug text-[#1E314E]">Registration.</p>

                <RegisterForm
                    :form="form"
                    :prodis="props.prodis"
                    :jurusan="props.jurusan"
                    :captcha-src="captchaSrc"
                    :refresh-captcha="refreshCaptcha"
                    @submit="submit"
                />

                <!-- Login -->
                <p class="pt-2 text-center text-xs sm:text-sm text-gray-500">
                    Sudah punya akun?
                    <Link href="/login" class="font-medium text-indigo-600 hover:text-indigo-500"> Log in </Link>
                </p>
            </div>

            <p class="mx-auto mt-8 w-full max-w-[22rem] text-center text-xs text-gray-400">
                © 2026 SIM Lab. All rights reserved.
            </p>
        </div>
    </div>

    <Sonner />
</template>
