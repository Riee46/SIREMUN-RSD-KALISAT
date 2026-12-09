import { memo } from "react";
import { NavLink } from "react-router-dom";
import { Icon } from "@iconify/react";
import type { sideBarMenuItem } from "../../../../../../types/sidebar";

interface SideBarItemProps {
    item : sideBarMenuItem;
    onClick?: () => void;
}

const SideBarNavItem = memo(({item, onClick} : SideBarItemProps) => {
    const isActionItem = item.id === "logout" || !item.path;
    if (isActionItem) {
        return (
            <div 
                onClick={onClick} 
                className="font-jakarta font-semibold flex items-center py-2.5 sm:py-2 my-1 text-[14px] sm:text-[15px] hover:bg-[#16B5A8] rounded-[10px] cursor-pointer transition-colors">
                <div className="flex gap-3 sm:gap-[16px] text-[#BA1A1A] mx-3 sm:mx-4 items-center min-w-0">
                    {item.icon && <Icon icon={item.icon} className="text-xl shrink-0" />}
                    <span className="text-[#BA1A1A] leading-snug">{item.label}</span>
                </div>
            </div>
        );
    }
    return (
        <NavLink to={item.path} className={({ isActive }) => `font-jakarta flex items-center font-semibold py-2.5 sm:py-2 text-[14px] sm:text-[15px] ${isActive ? "bg-[#16B5A8] text-white font-semibold text-[14px] shadow-md rounded-[10px]" : "hover:bg-[#16B5A8] rounded-xl"}`}>
            <div className="flex items-center gap-3 sm:gap-[16px] mx-3 sm:mx-4 min-w-0" onClick={onClick}>
                {item.icon && <Icon icon={item.icon} className="text-xl shrink-0" />}
                <span className="leading-snug">{item.label}</span>
            </div>
        </NavLink>
    )
})

export default SideBarNavItem