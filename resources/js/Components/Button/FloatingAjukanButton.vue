<script setup lang="ts">
// Tombol "Ajukan N" mengambang di bawah layar.
// - Mobile: selebar layar dengan celah kiri-kanan
// - Desktop (sm+): lebih ramping, ukuran pas isi, di tengah bawah
// Muncul hanya saat count > 0 dan visible = true.
// Dibungkus Teleport agar tidak terpengaruh transform/overflow layout.

defineProps<{
    /** Jumlah barang di keranjang */
    count: number;
    /** Kontrol tambahan dari halaman (mis. sembunyi saat modal terbuka) */
    visible?: boolean;
}>();

defineEmits<{
    (e: "ajukan"): void;
}>();
</script>

<template>
    <Teleport to="body">
        <div
            class="fixed left-4 right-4 z-[60] sm:left-1/2 sm:right-auto sm:-translate-x-1/2"
            style="bottom: calc(1rem + env(safe-area-inset-bottom, 0px))"
        >
            <Transition
                enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
                enter-from-class="translate-y-4 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
                leave-from-class="translate-y-0 opacity-100"
                leave-to-class="translate-y-4 opacity-0"
            >
                <button
                    v-if="count > 0 && (visible ?? true)"
                    type="button"
                    class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#1E314E] px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/25 ring-1 ring-white/10 transition hover:bg-[#2A4468] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E314E] focus-visible:ring-offset-2 active:scale-[0.98] motion-reduce:transition-none sm:w-auto sm:min-w-44 sm:px-5 sm:py-2 sm:font-medium sm:shadow-md dark:ring-white/20 dark:focus-visible:ring-offset-slate-900"
                    :aria-label="`Ajukan ${count} barang`"
                    @click="$emit('ajukan')"
                >
                    Ajukan
                    <span
                        class="inline-flex h-6 min-w-6 items-center justify-center rounded-md bg-white px-1.5 text-xs font-bold text-[#1E314E] sm:h-5 sm:min-w-5 sm:rounded sm:font-semibold"
                    >
                        {{ count }}
                    </span>
                </button>
            </Transition>
        </div>
    </Teleport>
</template>
