<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from "vue";
import { DateFormatter, getLocalTimeZone, type DateValue } from "@internationalized/date";
import type { DateRange } from "reka-ui";
import { RangeCalendar } from "@/Components/ui/range-calendar";
import { CalendarIcon, X } from "lucide-vue-next";

type Tujuan = "praktikum" | "penelitian" | "workshop" | "";
type Target = "pinjam" | "kembali";

const props = defineProps<{
    modelValue: DateRange;
    tujuan: Tujuan;
    minValue: DateValue;
}>();

const emit = defineEmits<{
    (e: "update:modelValue", value: DateRange): void;
}>();

const root = ref<HTMLElement | null>(null);
const panel = ref<HTMLElement | null>(null);
const open = ref(false);
const isDesktop = ref(false);
// shallowRef: objek tanggal (@internationalized/date) jangan dibongkar jadi reactive/UnwrapRef,
// supaya tipenya tetap DateValue dan tidak memicu error TypeScript.
const draft = shallowRef<DateRange>({ start: undefined, end: undefined });
let pemicu: HTMLElement | null = null;

const isRange = computed(() => props.tujuan !== "praktikum");

/* ── Format tampilan: "20 Nov 2026" ── */
const formatter = new DateFormatter("id-ID", { day: "numeric", month: "short", year: "numeric" });
const fmt = (d?: DateValue) => (d ? formatter.format(d.toDate(getLocalTimeZone())) : null);

const hitungHari = (r: DateRange): number | null => {
    if (!r.start || !r.end) return null;

    const tz = getLocalTimeZone();
    const selisih = r.end.toDate(tz).getTime() - r.start.toDate(tz).getTime();

    return Math.round(selisih / 86_400_000) + 1;
};

const bantuan = computed(() => {
    if (!isRange.value) return "Praktikum hanya 1 hari.";

    const batas = props.tujuan === "penelitian" ? "maksimal 3 bulan" : "tanpa batas maksimal";
    const lama = hitungHari(props.modelValue);

    return lama ? `Lama peminjaman: ${lama} hari (${batas})` : `Pilih tanggal kembali (${batas})`;
});

const petunjuk = computed(() => {
    if (!isRange.value) return "Ketuk tanggal peminjaman.";

    return draft.value.start && !draft.value.end
        ? "Sekarang pilih tanggal kembali."
        : "Ketuk tanggal pinjam, lalu tanggal kembali.";
});

const judul = computed(() => (isRange.value ? "Pilih tanggal peminjaman" : "Pilih tanggal pinjam"));

const lamaDraft = computed(() => hitungHari(draft.value));
const bisaTerapkan = computed(() => !!draft.value.start && !!draft.value.end);

const panelClass = computed(() =>
    isDesktop.value
        ? "absolute left-0 top-full z-30 mt-2 w-max max-w-[calc(100vw-2rem)] rounded-xl border border-border bg-card p-3 shadow-lg outline-none"
        : "absolute inset-x-0 bottom-0 max-h-[90vh] overflow-y-auto rounded-t-2xl border-t border-border bg-card p-4 pb-[max(1rem,env(safe-area-inset-bottom))] shadow-xl outline-none",
);

/* ── Buka / tutup ── */
function bukaPanel(target: Target, e: Event) {
    pemicu = e.currentTarget as HTMLElement;

    const { start, end } = props.modelValue;

    // Dari kotak "Kembali": pertahankan tanggal pinjam, ketukan berikutnya = tanggal kembali.
    draft.value = target === "kembali" && isRange.value && start ? { start, end: undefined } : { start, end };

    open.value = true;
    nextTick(() => panel.value?.focus());
}

function tutup() {
    open.value = false;
    nextTick(() => pemicu?.focus());
}

function terapkan() {
    const { start, end } = draft.value;
    if (!start || (isRange.value && !end)) return;

    emit("update:modelValue", { start, end: isRange.value ? end : start });
    tutup();
}

/* ── Pilih dari kalender ── */
// Tanggal yang tidak bisa dipilih sebagai tanggal kembali (hanya penelitian: lewat 3 bulan).
// Batas hanya berlaku saat tanggal pinjam sudah dipilih dan tanggal kembali belum.
function isUnavailable(date: DateValue) {
    if (props.tujuan !== "penelitian") return false;

    const { start, end } = draft.value;
    if (!start || end) return false;

    return date.toString() > start.add({ months: 3 }).toString();
}

function onDraft(val: DateRange | null) {
    if (!val?.start) return;

    const start = val.start;
    let end = val.end;

    // Praktikum 1 hari: satu ketukan langsung dipakai dan panel menutup.
    if (!isRange.value) {
        emit("update:modelValue", { start, end: start });
        tutup();
        return;
    }

    // Jaga batas penelitian walau kalender memberi ujung yang melewati 3 bulan.
    if (end && props.tujuan === "penelitian") {
        const batasAkhir = start.add({ months: 3 });
        if (end.toString() > batasAkhir.toString()) end = batasAkhir;
    }

    draft.value = { start, end };
}

/* ── Keyboard, klik di luar, dan ukuran layar ── */
function onKeydown(e: KeyboardEvent) {
    if (e.key === "Escape" && open.value) {
        e.stopPropagation();
        tutup();
    }
}

function onPointerDown(e: PointerEvent) {
    if (!open.value || !isDesktop.value) return;

    if (root.value && !root.value.contains(e.target as Node)) open.value = false;
}

let mq: MediaQueryList | null = null;
const onMediaChange = (e: MediaQueryListEvent) => {
    isDesktop.value = e.matches;
};

onMounted(() => {
    mq = window.matchMedia("(min-width: 1024px)");
    isDesktop.value = mq.matches;
    mq.addEventListener("change", onMediaChange);

    document.addEventListener("keydown", onKeydown);
    document.addEventListener("pointerdown", onPointerDown);
});

// Di HP, kunci scroll halaman selama lembar kalender terbuka.
watch([open, isDesktop], () => {
    document.body.style.overflow = open.value && !isDesktop.value ? "hidden" : "";
});

onBeforeUnmount(() => {
    mq?.removeEventListener("change", onMediaChange);
    document.removeEventListener("keydown", onKeydown);
    document.removeEventListener("pointerdown", onPointerDown);
    document.body.style.overflow = "";
});

const boxClass =
    "flex min-h-[3.25rem] min-w-0 flex-col items-start justify-center gap-0.5 px-3 py-2 text-left transition-colors hover:bg-card focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#2B4770]/40";
</script>

<template>
    <div ref="root" class="relative">
        <!-- Kotak tanggal: Pinjam dan Kembali selalu satu baris -->
        <div
            class="grid overflow-hidden rounded-lg border border-input bg-muted"
            :class="isRange ? 'grid-cols-2 divide-x divide-input' : 'grid-cols-1'"
        >
            <button
                id="tanggal-pinjam"
                type="button"
                aria-haspopup="dialog"
                :aria-expanded="open"
                :class="boxClass"
                @click="bukaPanel('pinjam', $event)"
            >
                <span class="text-[11px] text-muted-foreground">Pinjam</span>
                <span class="flex w-full min-w-0 items-center gap-1.5 text-sm font-medium text-foreground">
                    <CalendarIcon class="h-3.5 w-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <span class="truncate">{{ fmt(modelValue.start) ?? "Pilih tanggal" }}</span>
                </span>
            </button>

            <button
                v-if="isRange"
                id="tanggal-kembali"
                type="button"
                aria-haspopup="dialog"
                :aria-expanded="open"
                :class="boxClass"
                @click="bukaPanel('kembali', $event)"
            >
                <span class="text-[11px] text-muted-foreground">Kembali</span>
                <span class="flex w-full min-w-0 items-center gap-1.5 text-sm font-medium">
                    <CalendarIcon class="h-3.5 w-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <span class="truncate" :class="modelValue.end ? 'text-foreground' : 'text-muted-foreground'">
                        {{ fmt(modelValue.end) ?? "Pilih tanggal" }}
                    </span>
                </span>
            </button>
        </div>

        <p class="mt-1.5 text-[11px] text-muted-foreground">{{ bantuan }}</p>

        <!-- Desktop: panel di bawah kotak. HP: lembar dari bawah layar (dipindah ke body). -->
        <Teleport to="body" :disabled="isDesktop">
            <div v-if="open" :class="isDesktop ? '' : 'fixed inset-0 z-50'">
                <div v-if="!isDesktop" class="absolute inset-0 bg-black/40" aria-hidden="true" @click="tutup" />

                <div ref="panel" tabindex="-1" role="dialog" :aria-modal="!isDesktop" :aria-label="judul" :class="panelClass">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-foreground">{{ judul }}</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">{{ petunjuk }}</p>
                        </div>
                        <button
                            type="button"
                            aria-label="Tutup kalender"
                            class="-mr-2 -mt-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                            @click="tutup"
                        >
                            <X class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="mt-2 flex justify-center">
                        <RangeCalendar
                            :model-value="draft"
                            :min-value="minValue"
                            :is-date-unavailable="isUnavailable"
                            prevent-deselect
                            @update:model-value="onDraft"
                        />
                    </div>

                    <!-- Ringkasan + tombol (hanya untuk penelitian & workshop) -->
                    <div v-if="isRange" class="mt-3 flex items-center gap-3 border-t border-border pt-3">
                        <p class="min-w-0 flex-1 text-xs leading-snug text-muted-foreground">
                            <template v-if="bisaTerapkan">
                                {{ fmt(draft.start) }} – {{ fmt(draft.end) }}
                                <span class="block font-medium text-foreground">{{ lamaDraft }} hari</span>
                            </template>
                            <template v-else>Pilih tanggal pinjam dan kembali.</template>
                        </p>
                        <button
                            type="button"
                            :disabled="!bisaTerapkan"
                            class="min-h-11 shrink-0 rounded-md bg-[linear-gradient(to_top_left,#395D93_0%,#2B4770_25%,#1E314E_60%)] px-5 text-xs font-semibold text-white transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50"
                            @click="terapkan"
                        >
                            Simpan
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
