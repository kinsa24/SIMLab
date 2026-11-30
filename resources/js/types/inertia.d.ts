import type { PengajuanDashboard } from "./models";

export {};

declare module "@inertiajs/core" {
    interface PageProps {
        auth: {
            user: {
                id: number;
                nama_lengkap: string;
                identifier: string;
                email: string | null;
                foto_profil: string | null;
                role: string;
            } | null;
        };
        flash: {
            success?: string;
            warning?: string;
            error?: string;
            import_summary?: string;
            isFirstLogin?: boolean;
            /** Sisa detik sebelum boleh meminta kode OTP lagi. */
            otp_retry_after?: number | null;
            /** Alasan permintaan OTP ditolak. */
            otp_retry_reason?: "resend" | "email_limit" | "ip_limit" | null;
        };
        /** Hanya untuk halaman Dashboard Mahasiswa (kartu progress pengajuan). */
        pengajuan?: PengajuanDashboard | null;
        /** Badge sidebar admin (mis. jumlah request barang menunggu). */
        menuBadges?: {
            requestBarang?: number | null;
            /** Pengajuan peminjaman yang belum disetujui. */
            peminjaman?: number | null;
            /** Ajuan pengembalian yang belum dicek. */
            pengembalian?: number | null;
        };
    }
}
