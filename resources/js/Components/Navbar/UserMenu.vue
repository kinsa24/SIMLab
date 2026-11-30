<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from "vue";
import { usePage, router } from "@inertiajs/vue3";
import ConfirmModal from "@/Components/Modal/ConfirmModal.vue";
import SmartLink from "@/Components/Link/SmartLink.vue";
import { useUserRoute } from "@/composables/useUserRoute";
import { stafPath } from "@/lib/stafPath";

interface AuthUser {
    nama_lengkap?: string;
    foto_profil?: string | null;
    role?: string;
}

const page = usePage();
const to = useUserRoute();

// Ambil data user dari auth props Inertia (disuplai controller/middleware)
const user = computed(
    () => (page.props.auth as { user?: AuthUser } | undefined)?.user,
);

const avatarUrl = computed(() => user.value?.foto_profil || null);
const displayName = computed(() => user.value?.nama_lengkap || "Pengguna");
const displayStatus = computed(() => {
    if (user.value?.role === "admin") return "Admin";
    if (user.value?.role === "laboran") return "Laboran";
    if (user.value?.role === "dosen") return "Dosen";
    return "Mahasiswa";
});
// Menu Profil tersedia untuk akun user (mahasiswa & dosen) dan staf.
// Admin membuka profil hanya lewat navbar (tidak ada di sidebar).
const profilUrl = computed(() => {
    const role = user.value?.role;

    if (role === "admin" || role === "laboran") return stafPath("/admin/profil");
    if (role === "mahasiswa" || role === "dosen") return to("profil");

    return null;
});
const punyaProfil = computed(() => profilUrl.value !== null);

const dropdownOpen = ref(false);
const dropdownRef = ref<HTMLElement | null>(null);
const showLogoutConfirm = ref(false);

const toggleDropdown = () => {
    dropdownOpen.value = !dropdownOpen.value;
};

const closeDropdown = () => {
    dropdownOpen.value = false;
};

const openLogoutConfirm = () => {
    closeDropdown();
    showLogoutConfirm.value = true;
};

const confirmLogout = () => {
    showLogoutConfirm.value = false;
    router.post("/logout");
};

const handleClickOutside = (event: MouseEvent) => {
    if (
        dropdownRef.value &&
        !dropdownRef.value.contains(event.target as Node)
    ) {
        closeDropdown();
    }
};

onMounted(() => {
    document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
});
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <!-- User Button -->
        <button
            type="button"
            @click="toggleDropdown"
            class="flex items-center text-gray-700 dark:text-gray-400"
        >
            <!-- Avatar -->
            <span
                class="mr-3 flex h-11 w-11 items-center justify-center overflow-hidden rounded-full border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-800"
            >
                <img
                    v-if="avatarUrl"
                    :src="avatarUrl"
                    alt="User"
                    class="h-full w-full object-cover"
                />

                <!-- Placeholder kosong (person icon) kalau belum ada foto -->
                <svg
                    v-else
                    class="h-6 w-6 text-gray-400 dark:text-gray-500"
                    viewBox="0 0 24 24"
                    fill="none"
                >
                    <circle
                        cx="12"
                        cy="8"
                        r="3.5"
                        stroke="currentColor"
                        stroke-width="1.5"
                    />
                    <path
                        d="M4.5 20C5.4 16.4 8.2 14.5 12 14.5C15.8 14.5 18.6 16.4 19.5 20"
                        stroke="currentColor"
                        stroke-width="1.5"
                        stroke-linecap="round"
                    />
                </svg>
            </span>

            <!-- Name + role label -->
            <div class="mr-1 hidden text-left sm:block">
                <span class="block font-medium text-theme-sm">
                    {{ displayName }}
                </span>
                <span class="block text-xs text-gray-500 dark:text-gray-400">
                    {{ displayStatus }}
                </span>
            </div>

            <!-- Chevron -->
            <svg
                :class="[
                    'h-5 w-5 transition-transform duration-200',
                    { 'rotate-180': dropdownOpen },
                ]"
                viewBox="0 0 20 20"
                fill="currentColor"
            >
                <path
                    fill-rule="evenodd"
                    d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.51a.75.75 0 01-1.08 0l-4.25-4.51a.75.75 0 01.02-1.06z"
                    clip-rule="evenodd"
                />
            </svg>
        </button>

        <!-- Dropdown -->
        <div
            v-if="dropdownOpen"
            class="absolute right-0 mt-[17px] flex w-[min(260px,calc(100vw-32px))] flex-col rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-dark"
        >
            <!-- User Info -->
            <div>
                <span
                    class="block font-medium text-gray-700 text-[11.9px] leading-[18px] dark:text-gray-400"
                >
                    {{ displayName }}
                </span>
                <span
                    class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400"
                >
                    {{ displayStatus }}
                </span>
            </div>

            <!-- Menu -->
            <ul
                v-if="punyaProfil"
                class="flex flex-col gap-0.5 border-b border-gray-200 py-2 dark:border-gray-800"
            >
                <li>
                    <SmartLink
                        :href="profilUrl!"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-gray-700 text-[11.9px] leading-[18px] hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5"
                    >
                        Profil
                    </SmartLink>
                </li>
            </ul>

            <!-- Logout -->
            <button
                type="button"
                @click="openLogoutConfirm"
                class="mt-1.5 flex w-full items-center gap-3 rounded-lg px-3 py-2 font-medium text-red-600 text-[11.9px] leading-[18px] transition-colors hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"
            >
                Log out
            </button>
        </div>
    </div>

    <ConfirmModal
        :show="showLogoutConfirm"
        title="Konfirmasi Logout"
        message="Yakin ingin keluar dari akun ini?"
        @confirm="confirmLogout"
        @cancel="showLogoutConfirm = false"
    />
</template>
