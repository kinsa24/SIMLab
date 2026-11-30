<script setup lang="ts">
import { useNavigasiSkeleton } from "@/composables/useNavigasiSkeleton";
import { useSidebar } from "@/composables/useSidebar";
import { useDelayedLoading } from "@/composables/useSkeletonDelay";

/**
 * Lapisan skeleton di area konten saat pindah halaman lewat Inertia.
 *
 * Navbar (z-40) dan sidebar (z-50) sengaja tidak tertutup supaya konteks
 * navigasi tetap terlihat. Posisi kiri mengikuti state sidebar. Skeleton baru
 * tampil setelah jeda singkat (useDelayedLoading) agar navigasi cepat tidak
 * berkedip.
 */
const { tujuan, aktif } = useNavigasiSkeleton();
const { sidebarOpen } = useSidebar();
const tampil = useDelayedLoading(aktif);
</script>

<template>
    <div
        v-if="tampil && tujuan"
        class="fixed top-[72px] right-0 bottom-0 z-30 overflow-y-auto bg-background transition-[left] duration-300"
        :class="sidebarOpen ? 'left-0 lg:left-64' : 'left-0'"
        role="status"
        aria-label="Memuat halaman"
    >
        <div class="mx-auto w-full max-w-screen-2xl px-4 pt-6 pb-4 md:p-6">
            <component :is="tujuan" />
        </div>
    </div>
</template>
