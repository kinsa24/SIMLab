import type { Component } from "vue";
import DashboardSkeleton from "@/Pages/Admin/Dashboard/Skeleton.vue";
import BarangSkeleton from "@/Pages/Admin/Barang/Skeleton.vue";
import InventarisSkeleton from "@/Pages/Admin/Inventaris/Skeleton.vue";
import RequestBarangAdminSkeleton from "@/Pages/Admin/RequestBarang/Main/Skeleton.vue";
import JenisSkeleton from "@/Pages/Admin/Jenis/Skeleton.vue";
import KategoriSkeleton from "@/Pages/Admin/Kategori/Skeleton.vue";
import LaboratoriumSkeleton from "@/Pages/Admin/Laboratorium/Skeleton.vue";
import SatuanSkeleton from "@/Pages/Admin/Satuan/Skeleton.vue";
import PenandatanganSuratSkeleton from "@/Pages/Admin/PenandatanganSurat/Skeleton.vue";
import PengadaanSkeleton from "@/Pages/Admin/Pengadaan/Main/Skeleton.vue";
import PengadaanCreateSkeleton from "@/Pages/Admin/Pengadaan/CreatePengadaan/Skeleton.vue";
import PengadaanDetailSkeleton from "@/Pages/Admin/Pengadaan/DetailPengadaan/Skeleton.vue";
import PeminjamanSkeleton from "@/Pages/Admin/Peminjaman/Main/Skeleton.vue";
import PeminjamanRiwayatSkeleton from "@/Pages/Admin/Peminjaman/Riwayat/Skeleton.vue";
import PengembalianSkeleton from "@/Pages/Admin/Pengembalian/Main/Skeleton.vue";
import StokOpnameSkeleton from "@/Pages/Admin/StokOpname/Main/Skeleton.vue";
import StokOpnameKegiatanSkeleton from "@/Pages/Admin/StokOpname/Kegiatan/Skeleton.vue";
import StokOpnameCreateSkeleton from "@/Pages/Admin/StokOpname/Create/Skeleton.vue";
import StokOpnameDetailSkeleton from "@/Pages/Admin/StokOpname/Detail/Skeleton.vue";
import LaporanPengadaanSkeleton from "@/Pages/Admin/Laporan/Pengadaan/Skeleton.vue";
import LaporanInventarisSkeleton from "@/Pages/Admin/Laporan/Inventaris/Skeleton.vue";
import LaporanStokOpnameSkeleton from "@/Pages/Admin/Laporan/StokOpname/Skeleton.vue";
import LaporanStokOpnameDetailSkeleton from "@/Pages/Admin/Laporan/StokOpname/SkeletonShow.vue";
import FaqAdminSkeleton from "@/Pages/Admin/FAQ/Main/Skeleton.vue";
import FeedbackAdminSkeleton from "@/Pages/Admin/Feedback/Main/Skeleton.vue";
import FeedbackPertanyaanSkeleton from "@/Pages/Admin/Feedback/Pertanyaan/Skeleton.vue";
import UserMahasiswaSkeleton from "@/Pages/Admin/User/Mahasiswa/Skeleton.vue";
import UserDosenSkeleton from "@/Pages/Admin/User/Dosen/Skeleton.vue";
import UserLaboranSkeleton from "@/Pages/Admin/User/Laboran/Skeleton.vue";
import InformasiPengaturanSkeleton from "@/Pages/Admin/InformasiPublik/Pengaturan/Skeleton.vue";
import InformasiTentangSkeleton from "@/Pages/Admin/InformasiPublik/Tentang/Skeleton.vue";
import InformasiBeritaSkeleton from "@/Pages/Admin/InformasiPublik/Berita/Skeleton.vue";
import InformasiLaboratoriumSkeleton from "@/Pages/Admin/InformasiPublik/Laboratorium/Skeleton.vue";
import InformasiStrukturSkeleton from "@/Pages/Admin/InformasiPublik/StrukturOrganisasi/Skeleton.vue";
import InformasiPanduanSkeleton from "@/Pages/Admin/InformasiPublik/Panduan/Skeleton.vue";
import ProfilStafSkeleton from "@/Pages/Admin/Profil/Skeleton.vue";

import UserDashboardSkeleton from "@/Pages/User/Dashboard/Skeleton.vue";
import AlatBahanSkeleton from "@/Pages/User/AlatBahan/Main/Skeleton.vue";
import AjukanPeminjamanSkeleton from "@/Pages/User/AlatBahan/Ajukan/Skeleton.vue";
import RequestBarangSkeleton from "@/Pages/User/RequestBarang/Main/Skeleton.vue";
import FeedbackSkeleton from "@/Pages/User/Feedback/Main/Skeleton.vue";
import RiwayatPinjamanSkeleton from "@/Pages/User/RiwayatPinjaman/Main/Skeleton.vue";
import RiwayatPinjamanDetailSkeleton from "@/Pages/User/RiwayatPinjaman/Detail/Skeleton.vue";
import ProfilSkeleton from "@/Pages/User/Profil/Skeleton.vue";
import BebasLabSkeleton from "@/Pages/User/Mahasiswa/BebasLab/Main/Skeleton.vue";
import FaqSkeleton from "@/Pages/FAQ/Skeleton.vue";

/**
 * Peta halaman → skeleton yang tampil saat navigasi Inertia dan saat boot
 * (refresh) halaman sistem.
 *
 * Impor statis, bukan lazy: skeleton kecil dan harus siap seketika ketika
 * navigasi dimulai. Kalau di-lazy, chunk-nya baru dimuat setelah `start`
 * sehingga overlay sempat kosong.
 *
 * Urutan penting: pola yang lebih spesifik harus berada sebelum pola umum
 * pada segmen yang sama (mis. `/admin/stok-opname/kegiatan/:id` sebelum
 * `/admin/stok-opname/:a/:b`).
 */
export interface EntriSkeleton {
    /** Dicocokkan dengan pathname tanpa trailing slash. */
    pola: RegExp;
    skeleton: Component;
}

const PREFIX_PENGGUNA = "(?:mahasiswa|dosen)";

const DAFTAR: EntriSkeleton[] = [
    // ── Admin ──────────────────────────────────────────────────────────────
    { pola: /^\/admin\/dashboard$/, skeleton: DashboardSkeleton },
    { pola: /^\/admin\/laboratorium$/, skeleton: LaboratoriumSkeleton },
    { pola: /^\/admin\/penandatangan-surat$/, skeleton: PenandatanganSuratSkeleton },
    { pola: /^\/admin\/jenis$/, skeleton: JenisSkeleton },
    { pola: /^\/admin\/kategori$/, skeleton: KategoriSkeleton },
    { pola: /^\/admin\/satuan$/, skeleton: SatuanSkeleton },
    { pola: /^\/admin\/data-alat-bahan$/, skeleton: BarangSkeleton },
    { pola: /^\/admin\/inventaris$/, skeleton: InventarisSkeleton },
    { pola: /^\/admin\/request-barang$/, skeleton: RequestBarangAdminSkeleton },

    { pola: /^\/admin\/pengadaan$/, skeleton: PengadaanSkeleton },    { pola: /^\/admin\/pengadaan\/create$/, skeleton: PengadaanCreateSkeleton },
    { pola: /^\/admin\/pengadaan\/[^/]+\/[^/]+$/, skeleton: PengadaanDetailSkeleton },

    { pola: /^\/admin\/peminjaman$/, skeleton: PeminjamanSkeleton },
    { pola: /^\/admin\/peminjaman\/riwayat$/, skeleton: PeminjamanRiwayatSkeleton },

    { pola: /^\/admin\/pengembalian$/, skeleton: PengembalianSkeleton },

    { pola: /^\/admin\/stok-opname$/, skeleton: StokOpnameSkeleton },
    { pola: /^\/admin\/stok-opname\/create$/, skeleton: StokOpnameCreateSkeleton },
    { pola: /^\/admin\/stok-opname\/kegiatan\/[^/]+$/, skeleton: StokOpnameKegiatanSkeleton },
    { pola: /^\/admin\/stok-opname\/[^/]+\/[^/]+$/, skeleton: StokOpnameDetailSkeleton },

    // Menu "Laporan" mengarah ke /admin/laporan yang di-redirect ke stok opname.
    { pola: /^\/admin\/laporan$/, skeleton: LaporanStokOpnameSkeleton },
    { pola: /^\/admin\/laporan\/pengadaan$/, skeleton: LaporanPengadaanSkeleton },
    { pola: /^\/admin\/laporan\/inventaris$/, skeleton: LaporanInventarisSkeleton },
    { pola: /^\/admin\/laporan\/stok-opname$/, skeleton: LaporanStokOpnameSkeleton },
    { pola: /^\/admin\/laporan\/stok-opname\/detail$/, skeleton: LaporanStokOpnameDetailSkeleton },

    { pola: /^\/admin\/faq$/, skeleton: FaqAdminSkeleton },
    { pola: /^\/admin\/feedback$/, skeleton: FeedbackAdminSkeleton },
    { pola: /^\/admin\/feedback\/kategori\/[^/]+\/pertanyaan$/, skeleton: FeedbackPertanyaanSkeleton },
    { pola: /^\/admin\/users\/mahasiswa$/, skeleton: UserMahasiswaSkeleton },
    { pola: /^\/admin\/users\/dosen$/, skeleton: UserDosenSkeleton },
    { pola: /^\/admin\/users\/laboran$/, skeleton: UserLaboranSkeleton },

    { pola: /^\/admin\/informasi-publik\/pengaturan$/, skeleton: InformasiPengaturanSkeleton },
    // Menu "Konten" mengarah ke /admin/informasi-publik yang di-redirect ke pengaturan.
    { pola: /^\/admin\/informasi-publik$/, skeleton: InformasiPengaturanSkeleton },
    { pola: /^\/admin\/informasi-publik\/tentang$/, skeleton: InformasiTentangSkeleton },
    { pola: /^\/admin\/informasi-publik\/berita$/, skeleton: InformasiBeritaSkeleton },
    { pola: /^\/admin\/informasi-publik\/laboratorium$/, skeleton: InformasiLaboratoriumSkeleton },
    { pola: /^\/admin\/informasi-publik\/struktur-organisasi$/, skeleton: InformasiStrukturSkeleton },
    { pola: /^\/admin\/informasi-publik\/panduan$/, skeleton: InformasiPanduanSkeleton },

    // Profil akun staf (admin & laboran). Path /laboran dinormalkan ke /admin.
    { pola: /^\/admin\/profil$/, skeleton: ProfilStafSkeleton },

    // ── Pengguna (mahasiswa & dosen) ───────────────────────────────────────
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/dashboard$`), skeleton: UserDashboardSkeleton },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/faq$`), skeleton: FaqSkeleton },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/alat-bahan$`), skeleton: AlatBahanSkeleton },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/alat-bahan/ajukan$`), skeleton: AjukanPeminjamanSkeleton },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/request-barang$`), skeleton: RequestBarangSkeleton },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/feedback$`), skeleton: FeedbackSkeleton },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/riwayat-pinjaman$`), skeleton: RiwayatPinjamanSkeleton },
    {
        pola: new RegExp(`^/${PREFIX_PENGGUNA}/riwayat-pinjaman/[^/]+$`),
        skeleton: RiwayatPinjamanDetailSkeleton,
    },
    { pola: new RegExp(`^/${PREFIX_PENGGUNA}/profil$`), skeleton: ProfilSkeleton },
    { pola: /^\/mahasiswa\/bebas-lab$/, skeleton: BebasLabSkeleton },

    // Halaman publik yang tetap memakai layout sistem saat dibuka pengguna login.
    { pola: /^\/faq$/, skeleton: FaqSkeleton },
];

/** Skeleton untuk pathname tujuan, atau null bila halaman belum punya. */
export function skeletonUntuk(pathname: string): Component | null {
    // Area laboran memakai halaman yang sama dengan admin; samakan prefix
    // agar satu daftar pola menangani keduanya.
    const bersih = (pathname.replace(/\/+$/, "") || "/").replace(/^\/laboran(?=\/|$)/, "/admin");

    return DAFTAR.find((entri) => entri.pola.test(bersih))?.skeleton ?? null;
}
