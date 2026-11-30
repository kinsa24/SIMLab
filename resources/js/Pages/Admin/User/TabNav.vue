<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

defineProps<{
    /** Tab aktif dari halaman saat ini (backend merender komponen terpisah per role). */
    active: "mahasiswa" | "dosen" | "laboran";
}>();

const inactiveClass =
    "border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300";
const activeClass = "border-[#059669] text-[#059669]";
</script>

<template>
    <!-- Navigasi tab antar halaman Kelola User (pola FAQ: di bawah hero) -->
    <div class="flex gap-1 border-b border-gray-200 dark:border-gray-800">
        <Link
            href="/admin/users/mahasiswa"
            :class="['border-b-2 px-4 py-2.5 text-xs font-medium transition', active === 'mahasiswa' ? activeClass : inactiveClass]"
        >
            Mahasiswa
        </Link>

        <Link
            href="/admin/users/dosen"
            :class="['border-b-2 px-4 py-2.5 text-xs font-medium transition', active === 'dosen' ? activeClass : inactiveClass]"
        >
            Dosen
        </Link>

        <Link
            href="/admin/users/laboran"
            :class="['border-b-2 px-4 py-2.5 text-xs font-medium transition', active === 'laboran' ? activeClass : inactiveClass]"
        >
            Laboran
        </Link>
    </div>
</template>
