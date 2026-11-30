import { onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";
import type { ComponentPublicInstance } from "vue";

/**
 * Garis bawah tunggal yang bergeser antar menu desktop.
 * Hanya dipakai oleh NavMenuDesktop.
 */
export function useGarisAktif(menuAktif: Ref<string | null>) {
    const elNav = ref<HTMLElement | null>(null);
    const elMenu: Record<string, HTMLElement> = {};
    const garis = ref({ x: 0, lebar: 0, tampil: false });
    const siapAnimasi = ref(false);
    let pengamatUkuran: ResizeObserver | undefined;

    function simpanElMenu(el: Element | ComponentPublicInstance | null, id: string) {
        if (el instanceof HTMLElement) {
            elMenu[id] = el;
        }
    }

    function perbaruiGaris() {
        const el = menuAktif.value ? elMenu[menuAktif.value] : undefined;

        // offsetWidth bernilai 0 saat menu desktop tersembunyi.
        if (!el || el.offsetWidth === 0) {
            garis.value = { ...garis.value, tampil: false };
            siapAnimasi.value = false;
            return;
        }

        const gaya = window.getComputedStyle(el);
        const kiri = parseFloat(gaya.paddingLeft);
        const kanan = parseFloat(gaya.paddingRight);

        garis.value = {
            x: el.offsetLeft + kiri,
            lebar: el.offsetWidth - kiri - kanan,
            tampil: true,
        };

        // Transisi diaktifkan setelah posisi pertama agar garis tidak meluncur dari ujung kiri.
        if (!siapAnimasi.value) {
            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => (siapAnimasi.value = garis.value.tampil));
            });
        }
    }

    watch(menuAktif, perbaruiGaris, { flush: "post" });

    onMounted(() => {
        if (elNav.value) {
            pengamatUkuran = new ResizeObserver(perbaruiGaris);
            pengamatUkuran.observe(elNav.value);
        }

        perbaruiGaris();
        void document.fonts?.ready.then(perbaruiGaris);
    });

    onBeforeUnmount(() => {
        pengamatUkuran?.disconnect();
    });

    return { elNav, simpanElMenu, garis, siapAnimasi };
}
