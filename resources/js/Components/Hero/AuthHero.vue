<script setup lang="ts">
import DotDecorations from "@/Components/Decoration/DotDecorations.vue";
</script>

<template>
    <div class="relative hidden w-full flex-col items-center overflow-hidden px-6 py-10 font-jakarta lg:flex lg:min-w-0 lg:flex-1 lg:px-10 xl:px-12 xl:py-14">
        <!-- Lapisan 1: foto background -->
        <img
            src="/images/Menara-Pinisi-UNM.jpg"
            alt="Menara Pinisi UNM"
            class="absolute inset-0 z-0 h-full w-full object-cover object-[55%_bottom]"
        />

        <!-- Lapisan 2: overlay pudar di atas, makin transparan ke bawah -->
        <div
            class="absolute inset-0 z-[1]"
            style="background: linear-gradient(to bottom, rgba(238, 243, 250, 0.95) 0%, rgba(238, 243, 250, 0.88) 35%, rgba(238, 243, 250, 0.25) 70%, rgba(238, 243, 250, 0) 100%)"
        ></div>

        <!-- Lapisan 3: gelap tipis di dasar agar keterangan terbaca -->
        <div class="absolute inset-x-0 bottom-0 z-[1] h-28 bg-gradient-to-t from-[#1e3350]/70 to-transparent"></div>

        <!-- Lapisan 4: kotak titik-titik -->
        <div class="pointer-events-none absolute inset-0 z-[2]">
            <DotDecorations />
        </div>

        <!-- Lapisan 5: teks dan logo (atas) -->
        <div class="relative z-10 mt-8 w-full max-w-[44rem] text-center xl:mt-12">
            <img
                src="/images/UNM_JTIK1.svg"
                alt="JTIK UNM - Informatics & Computer Engineering"
                class="mx-auto mb-5 h-20 w-auto object-contain xl:mb-6 xl:h-28"
            />
            <p class="font-medium leading-snug text-[#393d43]">
                <span class="block font-[Lora] text-[16px] font-medium tracking-wide xl:text-[20px]">
                    Selamat Datang di Sistem Informasi Manajemen Laboratorium
                </span>
                <span class="mt-2 block font-[Sora] text-[18px] font-bold tracking-tight xl:text-[24px]">
                    Jurusan Teknik Informatika dan Komputer Universitas Negeri Makassar
                </span>
            </p>
        </div>

        <p class="absolute inset-x-0 bottom-6 z-10 text-center font-[Sora] text-[13px] font-medium tracking-wide text-white/90">
            Menara Phinisi · Universitas Negeri Makassar
        </p>
    </div>
</template>