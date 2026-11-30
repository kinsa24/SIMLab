<script setup lang="ts">
import Sidebar from "@/Components/Sidebar/Index.vue";
import SidebarProvider from "@/Components/Sidebar/SidebarProvider.vue";
import Backdrop from "@/Components/Backdrop/Index.vue";
import Navbar from "@/Components/Navbar/Index.vue";
import Footer from "@/Components/Footer/Index.vue";
import Sonner from "@/Components/ui/sonner/Sonner.vue";
import NavigasiSkeleton from "@/Components/Skeleton/NavigasiSkeleton.vue";
import { useFlashToasts } from "@/composables/useFlashToasts";

import {
    menuGroups as defaultMenuGroups,
    type MenuGroup,
} from "@/config/Navigation/menuAdmin";

import { computed, onMounted, onUnmounted } from "vue";
import { usePage } from "@inertiajs/vue3";
import { useSidebar } from "@/composables/useSidebar";
import {
    propsTransaksiUntukHalaman,
    scheduleRealtimeReload,
    terimaStokRealtime,
} from "@/lib/realtimeReload";

const props = defineProps<{
    menuGroups?: MenuGroup[];
}>();

const { sidebarOpen } = useSidebar();

const page = usePage();
const role = computed(
    () =>
        (page.props.auth as { user?: { role?: string } } | undefined)?.user
            ?.role,
);

// Sembunyikan item menu yang dibatasi role (mis. menu User hanya untuk admin),
// lalu arahkan href ke area sesuai peran (admin /admin, laboran /laboran).
const menuGroups = computed<MenuGroup[]>(() => {
    const sumber = props.menuGroups ?? defaultMenuGroups;

    return sumber
        .map((grup) => ({
            ...grup,
            items: grup.items
                .filter(
                    (item) =>
                        !item.roles ||
                        (!!role.value && item.roles.includes(role.value)),
                )
                .map((item) => ({
                    ...item,
                    href: item.href ? stafPath(item.href) : item.href,
                    children: item.children?.map((child) => ({
                        ...child,
                        href: stafPath(child.href),
                    })),
                })),
        }))
        .filter((grup) => grup.items.length > 0);
});

useFlashToasts();

// Tandai <body> sebagai panel admin: kontrol isian di dalamnya tampil 14px
// (lihat aturan `.admin-shell` di app.css). Dipasang di <body>, bukan di
// elemen layout, karena modal dan dropdown di-Teleport ke body.
onMounted(() => {
    document.body.classList.add("admin-shell");
});

onUnmounted(() => {
    document.body.classList.remove("admin-shell");
});


onMounted(() => {
    if (!window.Echo) {
        return;
    }

    window.Echo.private("admin.transactions").listen(
        ".transactions.updated",
        () => {
            // Badge sidebar (request/peminjaman/pengembalian) selalu ikut
            // disegarkan di halaman staf mana pun, tanpa mengganggu isian
            // formulir karena partial reload hanya mengambil `menuBadges`.
            const hanyaHalaman = propsTransaksiUntukHalaman(window.location.pathname);

            scheduleRealtimeReload(
                hanyaHalaman ? [...hanyaHalaman, "menuBadges"] : ["menuBadges"],
            );
        },
    );

    // Daftar Kelola User hanya relevan (dan hanya diizinkan) untuk admin.
    if (role.value === "admin") {
        window.Echo.private("admin.users").listen(".user.updated", () => {
            if (!window.location.pathname.startsWith("/admin/users")) {
                return;
            }

            scheduleRealtimeReload(["users", "userMeta"]);
        });
    }

    // Stok realtime: angka stok di halaman Data Alat & Bahan diperbarui
    // langsung oleh komponen halaman, bukan dengan reload.
    window.Echo.private("stok").listen(".stok.updated", (items: unknown) => {
        terimaStokRealtime(items);
    });
});

onUnmounted(() => {
    window.Echo?.leave("admin.transactions");
    window.Echo?.leave("admin.users");
    window.Echo?.leave("stok");
});
</script>

<template>
    <SidebarProvider>
        <div class="min-h-screen bg-gray-100 dark:bg-slate-900">
            <Sidebar :menu-groups="menuGroups" />

            <Backdrop />

            <Sonner />

            <div
                class="min-h-screen transition-[padding-left] duration-300"
                :class="sidebarOpen ? 'lg:pl-64' : 'lg:pl-0'"
            >
                <Navbar />

                <main class="min-h-[calc(100vh-72px)]">
                    <NavigasiSkeleton />

                    <div class="mx-auto w-full max-w-screen-2xl px-4 pt-6 pb-4 md:p-6">
                        <slot />
                    </div>
                </main>

                <Footer />
            </div>
        </div>
    </SidebarProvider>
</template>
