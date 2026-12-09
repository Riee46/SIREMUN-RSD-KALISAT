import type { Icon } from "@iconify/react";

export interface sideBarMenuItem {
    id: string;
    label: string;
    icon?: string;
    path: string;
    badge?: number;
    children?: sideBarMenuItem[];
    disabled?: boolean;
    permission?: string;
    allowedRoles?: string[]
}