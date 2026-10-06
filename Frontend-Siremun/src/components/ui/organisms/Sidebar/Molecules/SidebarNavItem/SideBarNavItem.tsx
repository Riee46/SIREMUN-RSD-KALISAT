import { memo } from "react";
import { NavLink } from "react-router-dom";
import { Icon } from "@iconify/react";
import type { sideBarMenuItem } from "../../../../../../types/sidebar";

interface SideBarItemProps {
    item : sideBarMenuItem;
    onClick?: React.MouseEventHandler<HTMLDivElement>;
}

const SideBarNavItem = memo(({item, onClick} : SideBarItemProps) => {
    const isActionItem = item.id === "logout" || !item.path;
    if (isActionItem) {
        return (
            <div 
                onClick={onClick} 
                className="flex items-center mx-5 py-2 my-1 text-[15px] hover:bg-[#149c90] rounded-[10px] cursor-pointer transition-colors"
            >
                <div className="flex gap-[16px] text-black mx-4 items-center">
                    {item.icon && <Icon icon={item.icon} className="text-xl" />}
                    <span>{item.label}</span>
                </div>
            </div>
        );
    }
    return (
        <NavLink to={item.path} className={({ isActive }) => `flex items-center mx-5 py-2 justify-items-center text-[15px] ${isActive ? "bg-[#89C5C0] font-bold text-[14px] shadow-md rounded-[10px] border" : "hover:bg-[#149c90]"}`}>
            <div className="flex gap-[16px] text-black mx-4" onClick={onClick}>
                {item.icon && <Icon icon={item.icon} className="text-xl" />}
                <span>{item.label}</span>
            </div>
        </NavLink>
    )
})

export default SideBarNavItem