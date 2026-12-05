import "@fontsource-variable/roboto";
import "@fontsource-variable/roboto/wght-italic.css";
import "@fontsource-variable/plus-jakarta-sans";
import "@fontsource-variable/inter";

import "./bootstrap";

import { createInertiaApp, router } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { createApp, h, type App, type DefineComponent } from "vue";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";
import { kosongkanKeranjang } from "@/Pages/User/AlatBahan/composables/useKeranjang";
import { skeletonUntuk } from "@/Components/Skeleton/registry";
import { stafPath } from "@/lib/stafPath";

// Sediakan helper path area staf secara global (seperti route() dari Ziggy)
// supaya komponen halaman bersama tidak perlu mengimpor berkali-kali.
(window as unknown as { stafPath: typeof stafPath }).stafPath = stafPath;

const appName = import.meta.env.VITE_APP_NAME || "SIM Lab";

// Halaman landing dimuat langsung (masuk bundle utama) supaya markah halaman
// sudah ada saat app ter-mount, tanpa menunggu chunk terpisah. Halaman lain lazy.
const halamanEager = import.meta.glob<DefineComponent>("./Pages/Landing/**/*.vue", { eager: true });

// Landing sudah masuk bundle utama, jadi jangan didaftarkan lagi sebagai chunk lazy.
// Skeleton juga dikecualikan: bukan halaman Inertia, dan sudah diimpor statis oleh
// Components/Skeleton/registry.ts (mendaftarkannya lagi di sini memicu
// INEFFECTIVE_DYNAMIC_IMPORT karena modulnya tidak bisa dipisah ke chunk sendiri).
const halamanLazy = import.meta.glob<DefineComponent>([
    "./Pages/**/*.vue",
    "!./Pages/Landing/**/*.vue",
    "!./Pages/**/*Skeleton*.vue",
]);

// ---------------------------------------------------------------------------
// Pemulihan posisi scroll saat reload.
//
// Landing dirender di browser (Inertia), jadi tanpa bantuan ini browser sempat
// melukis halaman dari posisi atas (hero) sebelum posisi terakhir dipulihkan.
// Kita simpan posisi sebelum halaman ditinggalkan, lalu pulihkan tepat setelah
// app ter-mount — masih di task yang sama, sehingga belum ada frame yang dilukis.
// ---------------------------------------------------------------------------
const SCROLL_STORAGE_KEY = "simlab:scroll-restore";

interface PosisiScroll {
    url: string;
    y: number;
}

const navigationEntry = performance.getEntriesByType("navigation")[0] as
    | PerformanceNavigationTiming
    | undefined;
const halamanReload = navigationEntry?.type === "reload";
const urlTanpaHash = () => `${window.location.pathname}${window.location.search}`;

const simpanPosisiScroll = () => {
    try {
        const data: PosisiScroll = {
            url: urlTanpaHash(),
            y: Math.round(window.scrollY),
        };

        sessionStorage.setItem(SCROLL_STORAGE_KEY, JSON.stringify(data));
    } catch {
        // sessionStorage bisa diblokir (mis. mode privat); abaikan saja.
    }
};

const posisiScrollTersimpan = (): number | null => {
    try {
        const mentah = sessionStorage.getItem(SCROLL_STORAGE_KEY);

        if (!mentah) {
            return null;
        }

        const data = JSON.parse(mentah) as Partial<PosisiScroll>;

        if (data.url !== urlTanpaHash() || typeof data.y !== "number" || !Number.isFinite(data.y)) {
            return null;
        }

        return Math.max(0, data.y);
    } catch {
        return null;
    }
};

const posisiAwal = halamanReload ? posisiScrollTersimpan() : null;
const hashAwal = window.location.hash;

// Hash sisa klik menu bisa memaksa browser melompat ke section tertentu saat
// reload. Saat reload kita lepas hash-nya: posisi scroll tersimpan lebih akurat.
if (posisiAwal !== null && hashAwal) {
    window.history.replaceState(window.history.state, "", urlTanpaHash());
}

window.addEventListener("pagehide", simpanPosisiScroll);

const pulihkanPosisiScroll = () => {
    if (posisiAwal === null) {
        return;
    }

    window.scrollTo(0, posisiAwal);

    // Cadangan bila tinggi halaman belum final (mis. font/gambar belum selesai).
    requestAnimationFrame(() => {
        if (Math.abs(window.scrollY - posisiAwal) > 1) {
            window.scrollTo(0, posisiAwal);
        }
    });
};

/**
 * Skeleton boot dirender server (app.blade.php) supaya layar tidak putih
 * selama CSS/JS/chunk halaman awal dimuat. Hapus tepat setelah Vue ter-mount;
 * masih di task yang sama, jadi tidak ada frame skeleton yang sempat dilukis
 * di atas halaman asli.
 */
const hapusBootSkeleton = () => {
    document.getElementById("boot-skeleton")?.remove();
};

/**
 * Skeleton boot halaman.
 *
 * `app.blade.php` hanya merender kerangka sistem (sidebar + navbar) supaya
 * layar tidak putih sebelum JS siap. Begitu bundle utama jalan, area kontennya
 * diisi skeleton halaman yang dituju — komponen Vue yang sama dengan skeleton
 * navigasi (`Components/Skeleton/registry.ts`), jadi tidak ada markup ganda.
 *
 * Dipasang sebelum `createInertiaApp` karena pada titik ini chunk halaman awal
 * masih diunduh (halaman non-landing dimuat lazy). Tanpa langkah ini, refresh
 * menampilkan area konten kosong sampai chunk halaman selesai.
 *
 * Halaman yang belum punya skeleton dibiarkan kosong.
 */
let appBoot: App | null = null;

const tampilkanSkeletonBoot = () => {
    const konten = document.getElementById("boot-skeleton-konten");

    if (!konten) {
        return;
    }

    const skeleton = skeletonUntuk(window.location.pathname);

    if (!skeleton) {
        return;
    }

    konten.replaceChildren();
    appBoot = createApp({ render: () => h(skeleton) });
    appBoot.mount(konten);
};

tampilkanSkeletonBoot();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => {
        const eager = halamanEager[`./Pages/${name}.vue`];
        if (eager) {
            return eager;
        }

        return resolvePageComponent(`./Pages/${name}.vue`, halamanLazy);
    },
    setup({ el, App, props, plugin }) {
        const kosongkanJikaGuest = (pageProps: Record<string, unknown>) => {
            const auth = pageProps.auth;
            if (
                auth &&
                typeof auth === "object" &&
                "user" in auth &&
                auth.user === null
            ) {
                kosongkanKeranjang();
            }
        };

        kosongkanJikaGuest(props.initialPage.props);
        router.on("success", (event) => kosongkanJikaGuest(event.detail.page.props));

        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue);

        // Helper path area staf bisa dipakai di template komponen.
        app.config.globalProperties.stafPath = stafPath;

        app.mount(el);
        appBoot?.unmount();
        appBoot = null;
        hapusBootSkeleton();
        pulihkanPosisiScroll();

        return app;
    },
    progress: {
        color: "#4B5563",
    },
});
