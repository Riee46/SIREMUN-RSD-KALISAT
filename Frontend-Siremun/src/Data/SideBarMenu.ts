import type { sideBarMenuItem } from "../types/sidebar";

export const sideBarMenuItems: sideBarMenuItem[] = [
    { id: "dashboard", label: "Dashboard", path: "/", icon: "akar-icons:home-alt1", allowedRoles:["user", "ketua_remunerasi", "super_admin"] },
    { id: "profile", label: "Profile", path: "/Profile", icon: "la:id-card-alt", allowedRoles:["user", "ketua_remunerasi", "super_admin"] },
    { id: "tindakan", label: "Tindakan", path: "/Tindakan", icon: "fluent:tab-desktop-16-filled", allowedRoles:[""] },
    { id: "pegawai", label: "Pegawai", path: "/Pegawai", icon: "bx:group", allowedRoles:["super_admin", "ketua_remunerasi"] },
    { id: "remunerasi", label: "Remunerasi", path: "/Remunerasi", icon: "cil:money", allowedRoles:["super_admin", "ketua_remunerasi"] },
    { id: "riwayat", label: "Riwayat", path: "/Riwayat", icon: "carbon:execution-history", allowedRoles: [] },
    { id: "laporan", label: "Laporan", path: "/Laporan", icon: "mdi:gesture-tap-button", allowedRoles:[] },
    { id: "Manajemen Akun", label: "Manajemen Akun", path: "/Manajemen-akun", icon: "hugeicons:account-setting-01", allowedRoles:["super_admin"]},
    { id: "logout", label: "Logout", path: "/Logout", icon: "bitcoin-icons:exit-outline", allowedRoles: ["user", "ketua_remunerasi", "super_admin"] },
    { 
      id: "riwayat-remunerasi", 
      label: "Riwayat Remunerasi", 
      path: "/riwayat-remunerasi", 
      icon: "bx:user-check", 
      allowedRoles: ["user"] 
    },
    { id: "laporan-remunerasi", label:"Laporan", path:"/Laporan", icon:"akar-icons:file", allowedRoles:["ketua_remunerasi"]}
]