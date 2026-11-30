import { computed, nextTick, onBeforeUnmount, onMounted, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { useScrollSpy } from "@/composables/useScrollSpy";
import { SECTION_IDS, TINGGI_NAVBAR } from "@/Components/Navbar/menu";

/**
 * Navigasi section landing: menu aktif, gulir halus, dan kunci sorotan.
 * Dipanggil sekali di induk navbar; menu menerima menuAktif lewat props.
 */
export function useNavigasiSection() {
    const page = usePage();

    // Buang query (?) dan hash (#) agar "/#laboratorium" tetap dianggap landing.
    const diLanding = computed(() => String(page.url ?? "").split(/[?#]/)[0] === "/");

    // Hanya landing yang punya section; halaman /berita tidak ada target scroll.
    const { active } = useScrollSpy(computed(() => (diLanding.value ? SECTION_IDS : [])), TINGGI_NAVBAR + 2);

    // Selama gulir halus, sorotan dikunci ke menu tujuan.
    const tujuan = ref<string | null>(null);
    const menuAktif = computed(() => (diLanding.value ? (tujuan.value ?? active.value) : null));

    let timerGulir: number | undefined;

    function lepasKunci() {
        window.clearTimeout(timerGulir);
        tujuan.value = null;
    }

    // Gulir dianggap selesai jika tidak ada event scroll selama 150 ms.
    function tungguGulirSelesai() {
        window.clearTimeout(timerGulir);
        timerGulir = window.setTimeout(() => {
            if (tujuan.value) {
                active.value = tujuan.value;
            }
            tujuan.value = null;
        }, 150);
    }

    function saatGulir() {
        if (tujuan.value) {
            tungguGulirSelesai();
        }
    }

    /** Gulir halus ke section, lalu perbarui hash tanpa lompatan. */
    async function gulirHalus(id: string) {
        // Tunggu menu mobile menutup agar posisi section tidak bergeser.
        await nextTick();

        const target = document.getElementById(id);

        if (!target) {
            return;
        }

        const kurangiGerak = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        // Garis langsung bergeser ke menu yang diklik.
        tujuan.value = id;
        tungguGulirSelesai();

        target.scrollIntoView({
            behavior: kurangiGerak ? "auto" : "smooth",
            block: "start",
        });

        window.history.replaceState(window.history.state, "", `#${id}`);
    }

    /**
     * Navigasi menu section.
     * Di landing: gulir halus. Di halaman lain: buka landing lalu gulir halus.
     */
    function gulirKeSection(event: MouseEvent, id: string) {
        // Biarkan perilaku bawaan untuk klik dengan modifier (buka tab baru, dll).
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();

        if (diLanding.value && document.getElementById(id)) {
            void gulirHalus(id);
            return;
        }

        router.visit("/", {
            onSuccess: () => void gulirHalus(id),
        });
    }

    onMounted(() => {
        window.addEventListener("scroll", saatGulir, { passive: true });
        // Pengguna menggulir sendiri: kembalikan sorotan ke scroll spy.
        window.addEventListener("wheel", lepasKunci, { passive: true });
        window.addEventListener("touchmove", lepasKunci, { passive: true });
    });

    onBeforeUnmount(() => {
        window.removeEventListener("scroll", saatGulir);
        window.removeEventListener("wheel", lepasKunci);
        window.removeEventListener("touchmove", lepasKunci);
        window.clearTimeout(timerGulir);
    });

    return { diLanding, menuAktif, gulirKeSection };
}
