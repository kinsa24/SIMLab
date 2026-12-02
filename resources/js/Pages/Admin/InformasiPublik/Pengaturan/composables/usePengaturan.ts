import { computed, onBeforeUnmount, ref, watch, type Ref } from "vue";
import { useForm } from "@inertiajs/vue3";
import type { HeroFotoPublik, PengaturanMap } from "@/types/informasiPublik";
import { validasiFoto } from "@/lib/foto";

const BATAS_FOTO = 5;

interface FotoItem {
    token: string;
    id: number | null;
    file: File | null;
    preview: string | null;
}

export function usePengaturan(pengaturan: Ref<PengaturanMap>, heroFotos: Ref<HeroFotoPublik[]>) {
    const nilai = (key: string) => pengaturan.value[key] ?? "";

    const form = useForm({
        hero_foto_baru: [] as File[],
        hero_foto_urutan: [] as string[],
        hero_foto_hapus: [] as number[],
        layanan_peminjaman: nilai("layanan_peminjaman"),
        layanan_pengembalian: nilai("layanan_pengembalian"),
        layanan_bebas_lab: nilai("layanan_bebas_lab"),
        footer_deskripsi: nilai("footer_deskripsi"),
        footer_subjudul: nilai("footer_subjudul"),
        footer_alamat: nilai("footer_alamat"),
        footer_kontak: nilai("footer_kontak"),
        footer_telepon: nilai("footer_telepon"),
        footer_website: nilai("footer_website"),
        footer_maps: nilai("footer_maps"),
        footer_link_jtik: nilai("footer_link_jtik"),
        footer_link_ft: nilai("footer_link_ft"),
        footer_link_unm: nilai("footer_link_unm"),
        footer_instagram: nilai("footer_instagram"),
        footer_facebook: nilai("footer_facebook"),
        footer_youtube: nilai("footer_youtube"),
    });

    const fotos = ref<FotoItem[]>([]);
    const dihapus = ref<number[]>([]);
    const inputBerkas = ref<HTMLInputElement | null>(null);
    const peringatan = ref("");
    let penghitungBaru = 0;

    const sisaSlot = computed(() => Math.max(0, BATAS_FOTO - fotos.value.length));

    const errorFoto = computed(() => {
        const errors = form.errors as Record<string, string | undefined>;
        const pesan = Object.entries(errors)
            .filter(([kunci]) => kunci === "hero_foto_baru" || kunci.startsWith("hero_foto_baru."))
            .map(([, isi]) => isi)
            .filter((isi): isi is string => Boolean(isi));

        return [...new Set(pesan)];
    });

    function lepasPratinjau(item: FotoItem): void {
        if (item.file && item.preview) {
            URL.revokeObjectURL(item.preview);
        }
    }

    function sinkronkan(): void {
        form.hero_foto_urutan = fotos.value.map((item) => item.token);
        form.hero_foto_baru = fotos.value
            .filter((item): item is FotoItem & { file: File } => item.file !== null)
            .map((item) => item.file);
        form.hero_foto_hapus = [...dihapus.value];
    }

    function pulihkanDariServer(): void {
        fotos.value.forEach(lepasPratinjau);
        dihapus.value = [];
        fotos.value = heroFotos.value.map((foto) => ({
            token: `id:${foto.id}`,
            id: foto.id,
            file: null,
            preview: foto.url,
        }));
        sinkronkan();
    }

    function pilihBerkas(event: Event): void {
        const input = event.target as HTMLInputElement;
        const berkas = Array.from(input.files ?? []);
        input.value = "";
        peringatan.value = "";

        if (berkas.length === 0) {
            return;
        }

        const ruang = BATAS_FOTO - fotos.value.length;

        if (ruang <= 0) {
            peringatan.value = `Maksimal ${BATAS_FOTO} foto hero.`;
            return;
        }

        // Validasi tipe/ukuran sebelum file dikirim ke server.
        const valid: File[] = [];
        let pesanValidasi: string | null = null;

        berkas.slice(0, ruang).forEach((file) => {
            const pesan = validasiFoto(file);

            if (pesan) {
                pesanValidasi ??= pesan;
                return;
            }

            valid.push(file);
        });

        if (pesanValidasi) {
            peringatan.value = pesanValidasi;
        } else if (berkas.length > ruang) {
            peringatan.value = `Hanya ${ruang} foto pertama yang ditambahkan karena batas ${BATAS_FOTO} foto.`;
        }

        valid.forEach((file) => {
            const token = `baru:${++penghitungBaru}`;
            fotos.value.push({
                token,
                id: null,
                file,
                preview: URL.createObjectURL(file),
            });
        });

        sinkronkan();
    }

    function pindah(index: number, arah: -1 | 1): void {
        const tujuan = index + arah;

        if (tujuan < 0 || tujuan >= fotos.value.length) {
            return;
        }

        const [item] = fotos.value.splice(index, 1);

        if (!item) {
            return;
        }

        fotos.value.splice(tujuan, 0, item);
        sinkronkan();
    }

    function hapusFoto(index: number): void {
        const item = fotos.value[index];

        if (!item) {
            return;
        }

        if (item.id !== null) {
            dihapus.value.push(item.id);
        }

        lepasPratinjau(item);
        fotos.value.splice(index, 1);
        peringatan.value = "";
        sinkronkan();
    }

    function simpan(): void {
        sinkronkan();
        form.post(stafPath("/admin/informasi-publik/pengaturan"), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                peringatan.value = "";
                if (inputBerkas.value) {
                    inputBerkas.value.value = "";
                }
            },
        });
    }

    watch(heroFotos, pulihkanDariServer, { deep: true });

    onBeforeUnmount(() => {
        fotos.value.forEach(lepasPratinjau);
    });

    pulihkanDariServer();

    return {
        BATAS_FOTO,
        form,
        fotos,
        inputBerkas,
        peringatan,
        sisaSlot,
        errorFoto,
        pilihBerkas,
        pindah,
        hapusFoto,
        simpan,
    };
}
