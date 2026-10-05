import { Icon } from "@iconify/react";
import type { sideBarMenuItem } from "../types/sidebar";

export const sideBarMenuItems: sideBarMenuItem[] = [
    {
        id: "dashboard",
        label: "Dashboard",
        path: "/",
        icon: "akar-icons:home-alt1",
        allowedRoles:["User", "Ketua Remunerasi", "Superadmin"]
    },
    {
        id: "tindakan",
        label: "Tindakan",
        path: "/Tindakan",
        icon: "fluent:tab-desktop-16-filled",
        allowedRoles:["User"]
    },
    {
        id: "laporan",
        label: "Laporan",
        path: "/Laporan",
        icon: "mdi:gesture-tap-button",
        allowedRoles:["User"]
    },
    {
        id: "profile",
        label: "Profile",
        path: "/Profile",
        icon: "healthicons:ui-user-profile",
        allowedRoles:["User", "Ketua Remunerasi", "Super Admin"]
    }
]