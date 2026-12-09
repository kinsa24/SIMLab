<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayouts/index.vue";
import PageHero from "@/Components/Hero/PageHero.vue";
import { Head, Deferred } from "@inertiajs/vue3";
import type { AktivitasPeminjaman, FeedbackRatingOption, GrafikFeedback, GrafikPeminjaman, PengajuanBulanIni, PengajuanMenunggu, PenggunaRingkas, PinjamanAktifRingkas } from "@/types/models";
import RecentLoanTable from "./RecentLoanTable.vue";
import PengajuanCard from "./PengajuanCard.vue";
import PengajuanPeminjamanCard from "./PengajuanPeminjamanCard.vue";
import PinjamanAktifCard from "./PinjamanAktifCard.vue";
import PenggunaCard from "./PenggunaCard.vue";
import AktivitasPeminjamanPanel from "./AktivitasPeminjamanPanel.vue";
import GrafikPeminjamanCard from "./GrafikPeminjamanCard.vue";
import GrafikFeedbackCard from "./GrafikFeedbackCard.vue";
import { useDashboard } from "./composables/useDashboard";
import { useWelcomeAnim } from "./composables/useWelcomeAnim";
import type { DashboardActionableLoan } from "@/types/dashboard";
import GrafikPeminjamanCardSkeleton from "./GrafikPeminjamanCardSkeleton.vue";
import GrafikFeedbackCardSkeleton from "./GrafikFeedbackCardSkeleton.vue";
import AktivitasPeminjamanPanelSkeleton from "./AktivitasPeminjamanPanelSkeleton.vue";
import RecentLoanTableSkeleton from "./RecentLoanTableSkeleton.vue";

/**
 * `aktivitas`, `loans`, `grafik`, dan `grafikFeedback` dimuat lewat
 * `Inertia::defer`, jadi nilainya belum ada pada render pertama. Default kosong
 * mencegah Vue memperingatkan "Missing required prop"; isinya hanya dipakai di
 * dalam `<Deferred>` yang baru merender setelah data tiba.
 */
withDefaults(
    defineProps<{
        pengajuan: PengajuanBulanIni;
        pengajuanMenunggu: PengajuanMenunggu;
        pinjamanAktif: PinjamanAktifRingkas;
        pengguna: PenggunaRingkas;
        feedbackRatingOptions?: FeedbackRatingOption[];
        aktivitas?: AktivitasPeminjaman[];
        loans?: DashboardActionableLoan[];
        grafik?: GrafikPeminjaman;
        grafikFeedback?: GrafikFeedback;
    }>(),
    {
        feedbackRatingOptions: () => [],
        aktivitas: () => [],
        loans: () => [],
        grafik: () => ({ bulan: [], tahun: [] }),
        grafikFeedback: () => ({ tahun: [], kategori: [], sel: [] }),
    },
);

const { displayName, sapaan, tanggal } = useDashboard();
const { welcome } = useWelcomeAnim();
</script>

<template>
    <Head title="Dashboard" />

    <AdminLayout>
        <div class="font-sans space-y-3">
            <!-- Hero + 4 kartu (card overlap tepi bawah hero sebagai pematas) -->
            <div>
                <PageHero
                    variant="full"
                    actions-first-on-mobile
                    :title="sapaan + (displayName ? `, ${displayName}` : '') + '!'"
                    subtitle="Berikut ringkasan aktivitas laboratorium hari ini."
                    subtitle-class="mt-1"
                    :class="welcome ? 'rise' : ''"
                >
                    <template #actions>
                        <div
                            class="inline-flex items-center whitespace-nowrap rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium text-white"
                        >
                            {{ tanggal }}
                        </div>
                    </template>
                </PageHero>

                <!-- Kartu 1-4: mobile 2 kolom, lg 4 kolom sejajar.
                     Urutan: peminjaman bulan ini, pengajuan menunggu, pinjaman aktif, pengguna. -->
                <div class="relative z-10 -mt-12 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <PengajuanCard :pengajuan="pengajuan" :class="welcome ? 'rise' : ''" />
                    <PengajuanPeminjamanCard :pengajuan-menunggu="pengajuanMenunggu" :class="welcome ? 'rise' : ''" />
                    <PinjamanAktifCard :pinjaman-aktif="pinjamanAktif" :class="welcome ? 'rise' : ''" />
                    <PenggunaCard :pengguna="pengguna" :class="welcome ? 'rise' : ''" />
                </div>
            </div>

            <!-- Grafik Peminjaman (lebar tetap) + Grafik Feedback (kolom kanan, tinggi sama) -->
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.25fr)]">
                <Deferred :data="['grafik']">
                    <template #fallback>
                        <GrafikPeminjamanCardSkeleton class="lg:col-span-2" />
                    </template>

                    <GrafikPeminjamanCard :grafik="grafik" class="h-80 lg:col-span-2" :class="welcome ? 'rise' : ''" />
                </Deferred>

                <Deferred :data="['grafikFeedback']">
                    <template #fallback>
                        <GrafikFeedbackCardSkeleton />
                    </template>

                    <GrafikFeedbackCard
                        :grafik="grafikFeedback"
                        :rating-options="feedbackRatingOptions"
                        :class="welcome ? 'rise' : ''"
                    />
                </Deferred>
            </div>

            <!-- Aktivitas Peminjam Terbaru (kiri) + Ajuan Pengembalian & Terlambat (kanan), lebar sama -->
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <Deferred :data="['aktivitas']">
                    <template #fallback>
                        <AktivitasPeminjamanPanelSkeleton />
                    </template>

                    <AktivitasPeminjamanPanel :aktivitas="aktivitas" :class="welcome ? 'rise' : ''" />
                </Deferred>

                <Deferred :data="['loans']">
                    <template #fallback>
                        <RecentLoanTableSkeleton />
                    </template>

                    <RecentLoanTable :rows="loans" :class="welcome ? 'rise' : ''" />
                </Deferred>
            </div>
        </div>
    </AdminLayout>
</template>
