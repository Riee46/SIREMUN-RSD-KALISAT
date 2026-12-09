import React, { useState } from 'react'
import SiremunCardLogo from './Molecules/SiremunCardLogo/SiremunCardLogo'
import UserCard from './Molecules/UserCard/UserCard'
import { sideBarMenuItems } from '../../../../Data/SideBarMenu'
import { useAuth } from '../../../../contexts/AuthContext'
import SideBarNavItem from './Molecules/SidebarNavItem/SideBarNavItem'
import { useNavigate } from 'react-router-dom'
import type { sideBarMenuItem } from '../../../../types/sidebar'
import LogoutPopup from '../../molecules/Popup/LogoutPopup'
import { useSidebar } from '../../../../contexts/SidebarContext'

const Sidebar = () => {
  const { user, logout } = useAuth();
  const userRole = user?.role || '';
  const navigate = useNavigate();
  const [isLogOutPopoutOpen, setIsLogoutPopupOpen] = useState(false);
  const { isOpen, closeSidebar } = useSidebar();

  const handleMenuClick = (item: sideBarMenuItem) => {
    if (item.id === "logout") {
      setIsLogoutPopupOpen(true);
      return;
    }
    if (typeof window !== 'undefined' && window.innerWidth < 768) {
      closeSidebar?.();
    }
    navigate(item.path);
  };

  const handleConfirmLogout = async () => {
    setIsLogoutPopupOpen(false);
    await logout();
    navigate("/login", { replace: true });
  };

  const filterNavItem = sideBarMenuItems.filter((item) => {
    if (item.allowedRoles) {
      return item.allowedRoles.includes(userRole);
    }
    return true;
  });

  return (
    <>
      {isOpen && (
        <div
          onClick={() => closeSidebar?.()}
          className='fixed inset-0 bg-black/30 z-30 md:hidden'
        />
      )}
      <aside
        className={`bg-white w-[82vw] max-w-[300px] md:max-w-none md:w-[350px] h-dvh md:h-screen fixed top-0 left-0 z-40 flex flex-col shadow-lg transition-transform duration-300 ${isOpen ? 'translate-x-0' : '-translate-x-full'}`}
      >
        <div className='flex flex-col flex-1 overflow-y-auto px-3.5 md:px-4 pt-4'>
          <SiremunCardLogo />
          <div className='mt-3 md:mt-4'>
            <UserCard icon='ant-design:user-outlined' />
          </div>
          
          <h4 className='font-inter font-medium text-[#3C4947] mt-4 md:mt-6 mb-2 ml-2 uppercase text-xs tracking-wider'>
            MENU UTAMA
          </h4>

          <div className='w-full flex flex-col gap-1'>
            {filterNavItem
              .filter((item) => item.id !== "logout")
              .map((item) => (
                <SideBarNavItem
                  key={item.id}
                  item={item}
                  onClick={() => handleMenuClick(item)}
                />
            ))}
          </div>
        </div>

        <div className='px-3.5 md:px-4 pb-5 md:pb-6 pt-3 md:pt-4'>
          {filterNavItem
            .filter((item) => item.id === "logout")
            .map((item) => (
              <SideBarNavItem
                key={item.id}
                item={item}
                onClick={() => handleMenuClick(item)}
              />
          ))}
        </div>

        <LogoutPopup
          isOpen={isLogOutPopoutOpen}
          onClose={() => setIsLogoutPopupOpen(false)}
          onConfirm={handleConfirmLogout}
        />
      </aside>
    </>
  )
}

export default Sidebar