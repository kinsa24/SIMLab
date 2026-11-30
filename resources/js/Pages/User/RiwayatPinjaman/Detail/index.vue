<script setup lang="ts">
import { onUnmounted, ref, watch } from "vue";
import UserLayout from "@/Layouts/UserLayouts/index.vue";
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft } from "lucide-vue-next";
import PageHero from "@/Components/Hero/PageHero.vue";
import DetailPanel from "../DetailPanel.vue";
import { onRealtimeStatusPeminjaman } from "@/lib/realtimeReload";
import { useUserRoute } from "@/composables/useUserRoute";
import type { Peminjaman } from "@/types/models";

const props = defineProps<{
    peminjaman: Peminjaman;
}>();

const to = useUserRoute();

// Salinan lokal: status header diganti langsung dari payload event tanpa reload.
const peminjamanData = ref<Peminjaman>({ ...props.peminjaman });

watch(
    () => props.peminjaman,
    (peminjamanBaru) => {
        peminjamanData.value = { ...peminjamanBaru };
    },
);

const stopStatusRealtime = onRealtimeStatusPeminjaman((update) => {
    if (update.peminjaman_id !== peminjamanData.value.id) {
        return;
    }

    peminjamanData.value = {
        ...peminjamanData.value,
        status: update.status as Peminjaman["status"],
    };
});

onUnmounted(stopStatusRealtime);
</script>

<template>
    <UserLayout>
        <Head title="Detail Pinjaman" />

        <div class="font-sans lg:space-y-6">
            <!--
                Hero `blank`: teks disembunyikan (bukan dihapus) supaya tingginya
                persis sama dengan hero halaman Riwayat Pinjaman. Dengan begitu
                tidak ada lompatan tinggi saat berpindah dari daftar ke detail.
                Kotak detail menimpanya di mobile.
            -->
            <div class="relative">
                <PageHero
                    blank
                    title="Detail Pinjaman"
                    subtitle="Pantau status dan lihat detail setiap pengajuan peminjaman Anda."
                    variant="compact"
                />

                <!--
                    Di ruang kosong hero (absolut, jadi tidak menggeser kotak
                    maupun mengubah tinggi hero). `top-4` menurunkannya agar keluar
                    dari bawah navbar. Susunan vertikal: breadcrumb di atas,
                    tombol Back di bawahnya, keduanya rata kiri.
                -->
                <div class="absolute inset-x-0 top-6 z-20 flex flex-col items-start gap-2 pl-4 pr-4 lg:hidden">
                    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-xs">
                        <Link
                            :href="to('riwayat')"
                            class="truncate text-white/70 underline-offset-2 transition-colors hover:text-white hover:underline"
                        >
                            Riwayat Pinjaman
                        </Link>
                        <span class="shrink-0 text-white/50" aria-hidden="true">›</span>
                        <span class="truncate text-white/90" aria-current="page">Detail</span>
                    </nav>

                    <Link
                        :href="to('riwayat')"
                        class="inline-flex shrink-0 items-center gap-1.5 text-sm font-semibold text-white/90 transition-colors hover:text-white"
                    >
                        <ArrowLeft class="size-5 shrink-0" :stroke-width="3" aria-hidden="true" />
                        Kembali
                    </Link>
                </div>
            </div>

            <!-- Satu sumber tampilan detail: dipakai desktop (panel) & mobile (halaman ini). -->
            <div class="relative z-10 -mt-10 lg:mt-0">
                <DetailPanel :peminjaman="peminjamanData" />
            </div>
        </div>
    </UserLayout>
</template>
