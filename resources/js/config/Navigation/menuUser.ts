import type { MenuGroup } from "@/config/Navigation/menuAdmin";

export const userMenuGroups: MenuGroup[] = [
    {
        title: "",
        items: [
            {
                label: "Dashboard",
                route: "dashboard",
                icon: "DashboardIcon",
            },
            {
                label: "Ajukan Peminjaman",
                route: "alat-bahan",
                icon: "BoxIcon",
            },
            {
                label: "Riwayat Peminjaman",
                route: "riwayat",
                icon: "ListIcon",
            },
            {
                label: "Bebas Lab",
                route: "bebas-lab",
                icon: "ClipboardIcon",
                roles: ["mahasiswa"],
            },
            {
                label: "Usulan Barang",
                route: "request-barang",
                icon: "InboxIcon",
            },
            {
                label: "Feedback",
                route: "feedback",
                icon: "FaqIcon",
            },
            {
                label: "Profil",
                route: "profil",
                icon: "UserIcon",
            },
        ],
    },
];
