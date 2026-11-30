import { onBeforeUnmount, readonly, ref, toValue, watch } from "vue";
import type { MaybeRefOrGetter } from "vue";

/**
 * Jeda sebelum skeleton tampil. Request yang selesai lebih cepat dari ini
 * tidak menampilkan skeleton sama sekali, sehingga tidak ada kedipan.
 */
export const SKELETON_DELAY = 150;

/**
 * Tampilkan skeleton hanya bila keadaan `aktif` bertahan lebih lama dari `delay`.
 * Saat `aktif` kembali false, skeleton langsung disembunyikan dan timer dibatalkan.
 */
export function useDelayedLoading(aktif: MaybeRefOrGetter<boolean>, delay = SKELETON_DELAY) {
    const tampil = ref(false);
    let timer: ReturnType<typeof setTimeout> | null = null;

    const batalkan = () => {
        if (timer !== null) {
            clearTimeout(timer);
            timer = null;
        }
    };

    watch(
        () => toValue(aktif),
        (nilai) => {
            batalkan();

            if (nilai) {
                timer = setTimeout(() => {
                    tampil.value = true;
                    timer = null;
                }, delay);
            } else {
                tampil.value = false;
            }
        },
        { immediate: true },
    );

    onBeforeUnmount(batalkan);

    return readonly(tampil);
}

/**
 * Versi untuk fallback yang langsung ter-mount (mis. `<Deferred>`): skeleton
 * baru terlihat setelah `delay` ms sejak komponen dipasang. Layout tetap
 * memakai ukuran skeleton, jadi tidak ada pergeseran saat data tiba.
 */
export function useDelayedVisible(delay = SKELETON_DELAY) {
    const tampil = ref(false);
    const timer = setTimeout(() => {
        tampil.value = true;
    }, delay);

    onBeforeUnmount(() => clearTimeout(timer));

    return readonly(tampil);
}
