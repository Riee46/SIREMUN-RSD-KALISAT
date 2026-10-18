import type { sideBarMenuItem } from "../types/sidebar";

export const sideBarMenuItems: sideBarMenuItem[] = [
    {
        id: "dashboard",
        label: "Dashboard",
        path: "/",
        icon: "akar-icons:home-alt1",
        allowedRoles:["user", "ketua_remunerasi", "super_admin"]
    },
    {
        id: "tindakan",
        label: "Tindakan",
        path: "/Tindakan",
        icon: "fluent:tab-desktop-16-filled",
        allowedRoles:[""]
    },
    {
        id: "pegawai",
        label: "Kepegawaian",
        path: "/Pegawai",
        icon: "fluent:tab-desktop-16-filled",
        allowedRoles:[""]
    },
    {
        id: "riwayat",
        label: "Riwayat",
        path: "/Riwayat",
        icon: "carbon:execution-history",
        allowedRoles: []
    },
    {
        id: "laporan",
        label: "Laporan",
        path: "/Laporan",
        icon: "mdi:gesture-tap-button",
        allowedRoles:["ketua_remunerasi"]
    },
    {
        id: "profile",
        label: "Profile",
        path: "/Profile",
        icon: "la:id-card-alt",
        allowedRoles:["user", "ketua_remunerasi", "super_admin"]
    },
    {
        id: "logout",
        label: "Logout",
        path: "/Logout",
        icon: "bitcoin-icons:exit-outline",
        allowedRoles: ["user", "ketua_remunerasi", "super_admin"]
    }
]