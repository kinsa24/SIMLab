<!-- Dashboard user (index.vue) -->
<script setup lang="ts">
import { computed } from "vue";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import { ClipboardList, Plus, Smile } from "lucide-vue-next";
import ProgressPengajuanCard from "./ProgressPengajuanCard.vue";
import { useSapaanWaktu } from "@/composables/useSapaanWaktu";
import { useUserRoute } from "@/composables/useUserRoute";
import type { PengajuanDashboard } from "@/types/models";

const page = usePage();
const to = useUserRoute();

const user = computed(() => (page.props.auth as { user?: { nama_lengkap?: string } } | undefined)?.user);
const displayName = computed(() => user.value?.nama_lengkap ?? "");
const isMahasiswa = computed(() => page.props.auth?.user?.role === "mahasiswa");
const pengajuan = computed(() => (page.props.pengajuan as PengajuanDashboard | null | undefined) ?? null);

const { sapaan, tanggal } = useSapaanWaktu();
</script>

<template>
    <UserLayout>
        <Head title="Dashboard" />

        <div class="space-y-6">
            <!-- Mobile: logo hello di atas lalu sapaan. Md ke atas: sapaan kiri, logo kanan. -->
            <section class="grid gap-6 md:grid-cols-[1.1fr_1fr] md:items-center">
                <div class="order-2 flex min-w-0 flex-col justify-center md:order-1 md:pl-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ tanggal }}</p>

                    <!-- Chip sapaan: teks "Halo" lalu ikon senyum di kanannya -->
                    <div
                        class="mt-3 mb-1 flex w-fit items-center gap-1.5 rounded-full bg-[#395D93]/10 py-1 pr-2 pl-3 text-xs font-medium text-[#395D93] dark:bg-[#395D93]/20 dark:text-blue-300"
                    >
                        Halo
                        <Smile class="size-3.5 shrink-0" aria-hidden="true" />
                    </div>

                    <h1 class="text-xl leading-tight text-gray-900 sm:text-2xl dark:text-white/90">
                        <span class="font-normal">{{ sapaan }}{{ displayName ? ", " : "" }}</span
                        ><span v-if="displayName" class="break-words font-bold">{{ displayName }}</span
                        ><span class="font-normal">!</span>
                    </h1>

                    <p class="mt-1 max-w-xl text-sm text-gray-500 dark:text-gray-400">
                        Selamat datang di layanan
                        <span class="font-medium text-gray-700 dark:text-gray-300">Sistem Informasi Manajemen Laboratorium</span>
                    </p>

                    <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                        <Link
                            :href="to('alat-bahan')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-4 py-2.5 text-xs font-medium text-white transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-[#395D93]/40 focus:ring-offset-2"
                        >
                            <Plus class="size-4 shrink-0" aria-hidden="true" />
                            Ajukan Peminjaman
                        </Link>

                        <Link
                            v-if="isMahasiswa"
                            :href="to('bebas-lab')"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-center text-xs font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-300 focus:ring-offset-2 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800"
                        >
                            <ClipboardList class="size-4 shrink-0" aria-hidden="true" />
                            Cek &amp; Cetak Surat Bebas Lab
                        </Link>
                    </div>
                </div>

                <!-- Logo hello: di atas saat mobile, kolom kanan dari md ke atas. Tanpa kartu pembungkus. -->
                <img
                    src="/images/logo_hello.svg"
                    alt=""
                    aria-hidden="true"
                    class="order-1 h-auto w-full max-w-sm justify-self-center select-none object-contain md:order-2 md:max-h-[340px] md:max-w-none"
                />
            </section>

            <ProgressPengajuanCard v-if="pengajuan" :pengajuan="pengajuan" />
        </div>
    </UserLayout>
</template>
