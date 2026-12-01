import type { IconName } from "../../Components/Icons";

export interface MenuChild {
    label: string;
    href: string;
}

export interface MenuItem {
    label: string;
    href?: string;
    /** Nama route user (tanpa prefix role), diresolusi saat render. */
    route?: string;
    icon?: IconName;
    children?: MenuChild[];
    /** Batasi item ke role tertentu (user side: "mahasiswa" | "dosen"); kosong = semua role */
    roles?: string[];
    /**
     * Kunci badge di shared prop `menuBadges`. Angka ditampilkan di kanan item
     * dan disembunyikan bila 0/kosong. Mis. "requestBarang".
     */
    badgeKey?: string;
}

export interface MenuGroup {
    title: string;
    items: MenuItem[];
}

export const menuGroups: MenuGroup[] = [
    {
        title: "MAIN MENU",
        items: [
            {
                label: "Dashboard",
                href: "/admin/dashboard",
                icon: "DashboardIcon",
            },
            {
                label: "Laporan",
                icon: "ClipboardIcon",
                children: [
                    {
                        label: "Laporan Stok Opname",
                        href: "/admin/laporan/stok-opname",
                    },
                    {
                        label: "Laporan Pengadaan",
                        href: "/admin/laporan/pengadaan",
                    },
                    {
                        label: "Laporan Inventaris",
                        href: "/admin/laporan/inventaris",
                    },
                ],
            },
        ],
    },

    {
        title: "Inventaris",
        items: [
            {
                label: "Master Data",
                icon: "DatabaseIcon",
                children: [
                    {
                        label: "Data Alat & Bahan",
                        href: "/admin/data-alat-bahan",
                    },
                    {
                        label: "Laboratorium",
                        href: "/admin/laboratorium",
                    },
                    {
                        label: "Jenis",
                        href: "/admin/jenis",
                    },
                    {
                        label: "Satuan",
                        href: "/admin/satuan",
                    },
                    {
                        label: "Kategori",
                        href: "/admin/kategori",
                    },
                                        {
                        label: "Data Inventaris",
                        href: "/admin/inventaris",
                    },
                    {
                        label: "Data Surat",
                        href: "/admin/penandatangan-surat",
                    },
                ],
            },

            {
                label: "Pengadaan",
                href: "/admin/pengadaan",
                icon: "ShoppingCartIcon",
            },

            {
                label: "Request Barang",
                href: "/admin/request-barang",
                icon: "InboxIcon",
                badgeKey: "requestBarang",
            },

            {
                label: "Stock Opname",
                href: "/admin/stok-opname",
                icon: "ListIcon",
            },
        ],
    },

    {
        title: "Transaction",
        items: [
            {
                label: "Peminjaman",
                href: "/admin/peminjaman",
                icon: "ArrowRightIcon",
                badgeKey: "peminjaman",
            },
            {
                label: "Pengembalian",
                href: "/admin/pengembalian",
                icon: "ArrowLeftIcon",
                badgeKey: "pengembalian",
            },
        ],
    },

    {
        title: "SYSTEM MANAGEMENT",
        items: [
            {
                label: "Kelola User",
                href: "/admin/users/mahasiswa",
                icon: "UserIcon",
                roles: ["admin"],
            },
            {
                label: "Kelola FAQ",
                href: "/admin/faq",
                icon: "FaqIcon",
            },
            {
                label: "Kelola Landing Page",
                href: "/admin/informasi-publik",
                icon: "ClipboardIcon",
            },
            {
                label: "Kelola Feedback",
                href: "/admin/feedback",
                icon: "FaqIcon",
            },
        ],
    },

    {
        title: "ACCOUNT",
        items: [
            {
                label: "Profil",
                href: "/admin/profil",
                icon: "UserIcon",
                // Profil akun staf ditampilkan untuk laboran. Admin tidak
                // memakai menu ini, jadi grup dikosongkan untuknya.
                roles: ["laboran"],
            },
        ],
    },
];
