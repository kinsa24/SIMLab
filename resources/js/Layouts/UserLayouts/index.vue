<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { useSidebar } from "@/composables/useSidebar";
import { scheduleRealtimeReload, terimaStokRealtime, terimaStatusPeminjamanRealtime } from "@/lib/realtimeReload";
import { userStatusLabels } from "@/composables/usePeminjaman";
import { LogOut } from "lucide-vue-next";
import { toast } from "vue-sonner";

import Sidebar from "@/Components/Sidebar/Index.vue";
import SidebarProvider from "@/Components/Sidebar/SidebarProvider.vue";
import Backdrop from "@/Components/Backdrop/Index.vue";
import Navbar from "@/Components/Navbar/Index.vue";
import Footer from "@/Components/Footer/Index.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import NavigasiSkeleton from "@/Components/Skeleton/NavigasiSkeleton.vue";
import ConfirmModal from "@/Components/Modal/ConfirmModal.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";

import { userMenuGroups } from "@/config/Navigation/menuUser";
import { useUserRoute } from "@/composables/useUserRoute";
import type { MenuGroup } from "@/config/Navigation/menuAdmin";

const { sidebarOpen } = useSidebar();

useFlashToasts();

const page = usePage();
const to = useUserRoute();

// Item menu bisa dibatasi ke role tertentu (mis. Bebas Lab hanya mahasiswa)
const menuGroupsForRole = computed<MenuGroup[]>(() => {
    const role = page.props.auth?.user?.role;

    return userMenuGroups.map((group) => ({
        ...group,
        items: group.items
            .filter((item) => !item.roles || !role || item.roles.includes(role))
            .map((item) => ({
                ...item,
                href: item.route ? to(item.route) : item.href,
            })),
    }));
});

const userChannel = computed(() => {
    const userId = page.props.auth?.user?.id;
    const role = page.props.auth?.user?.role;

    if (userId === undefined || (role !== "mahasiswa" && role !== "dosen")) {
        return null;
    }

    return `user.${role}.${userId}`;
});

// Toast status hanya relevan di halaman peminjaman/riwayat mahasiswa.
function halamanRiwayatPinjaman(): boolean {
    const path = window.location.pathname.replace(/\/+$/, "");
    const riwayat = to("riwayat").replace(/\/+$/, "");

    return path === riwayat || path.startsWith(`${riwayat}/`);
}

onMounted(() => {
    if (!window.Echo || !userChannel.value) {
        return;
    }

    window.Echo.private(userChannel.value).listen(".user.updated", () => {
        // Data akun berubah: partial reload tidak dipakai karena props tiap
        // halaman user berbeda (profil, bebas lab, riwayat). Penjadwal tetap
        // membatasi frekuensi dan melewati tab yang tidak aktif.
        scheduleRealtimeReload();
    });

    window.Echo.private(userChannel.value).listen(".peminjaman.status.updated", (update: unknown) => {
        // Data halaman diperbarui langsung oleh komponen halaman melalui
        // listener di realtimeReload.ts (tanpa request HTTP).
        terimaStatusPeminjamanRealtime(update);

        if (!halamanRiwayatPinjaman() || !update || typeof update !== "object") {
            return;
        }

        const status = (update as { status?: unknown }).status;

        if (typeof status !== "string") {
            return;
        }

        toast.info("Status pinjaman diperbarui", {
            description: userStatusLabels(status),
        });
    });

    // Stok realtime untuk halaman Alat & Bahan. Angka stok diperbarui
    // langsung oleh komponen halaman, tanpa reload dan tanpa request HTTP.
    window.Echo.private("stok").listen(".stok.updated", (items: unknown) => {
        terimaStokRealtime(items);
    });
});

onUnmounted(() => {
    if (userChannel.value) {
        window.Echo?.leave(userChannel.value);
    }

    window.Echo?.leave("stok");
});

const { closeMobileSidebar } = useSidebar();

const showLogoutConfirm = ref(false);

const openLogoutConfirm = () => {
    closeMobileSidebar();
    showLogoutConfirm.value = true;
};

const logout = () => {
    showLogoutConfirm.value = false;
    router.post("/logout");
};
</script>

<template>
    <SidebarProvider>
        <div class="min-h-screen bg-gray-100 dark:bg-slate-900">
            <Sidebar :menu-groups="menuGroupsForRole" large-icons spacious-items>
                <template #footer>
                    <button
                        type="button"
                        title="Log out"
                        @click="openLogoutConfirm"
                        class="flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-red-400 transition-colors hover:bg-red-400/20 hover:text-red-300"
                    >
                        <LogOut class="size-5 shrink-0" />
                        <span>Log out</span>
                    </button>
                </template>
            </Sidebar>

            <Backdrop />

            <Sonner />

            <ConfirmModal
                :show="showLogoutConfirm"
                title="Konfirmasi Logout"
                message="Apakah Anda yakin ingin keluar dari akun ini?"
                @confirm="logout"
                @cancel="showLogoutConfirm = false"
            />

            <div class="min-h-screen transition-[padding-left] duration-300" :class="sidebarOpen ? 'lg:pl-64' : 'lg:pl-0'">
                <Navbar />

                <main class="min-h-[calc(100vh-72px)]">
                    <NavigasiSkeleton />

                    <div class="mx-auto w-full max-w-screen-2xl p-4 md:p-6">
                        <slot />
                    </div>
                </main>

                <Footer />
            </div>
        </div>
    </SidebarProvider>
</template>
