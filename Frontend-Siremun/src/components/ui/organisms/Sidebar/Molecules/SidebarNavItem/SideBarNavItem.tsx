import { memo } from "react";
import { NavLink } from "react-router-dom";
import { Icon } from "@iconify/react";
import type { sideBarMenuItem } from "../../../../../../types/sidebar";

interface SideBarItemProps {
    item : sideBarMenuItem;
}

const SideBarNavItem = memo(({item} : SideBarItemProps) => {
    const 
})