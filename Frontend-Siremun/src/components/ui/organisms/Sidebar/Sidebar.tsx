import React, { useState } from 'react'
import SiremunCardLogo from './Molecules/SiremunCardLogo/SiremunCardLogo'
import UserCard from './Molecules/UserCard/UserCard'
import { sideBarMenuItems } from '../../../../Data/SideBarMenu'
import { useAuth } from '../../../../contexts/AuthContext'
import SideBarNavItem from './Molecules/SidebarNavItem/SideBarNavItem'
import { replace, useNavigate } from 'react-router-dom'
import type { sideBarMenuItem } from '../../../../types/sidebar'
import LogoutPopup from '../../molecules/Popup/LogoutPopup'
import { useSidebar } from '../../../../contexts/SidebarContext'

const Sidebar = () => {
  const {user} = useAuth();
  const userRole = user?.role || '';
  const { logout } = useAuth();
  const useNavigateInstance = useNavigate()
  const [isLogOutPopoutOpen, setIsLogoutPopupOpen] = useState(false);
  const { isOpen } = useSidebar();

  // const handleMenuClick = async (path: string, id: string) => {
  //   if (id === "logout") {
  //     setIsLogoutPopupOpen(true);
  //     return;
  //   }
  //   useNavigateInstance(path);
  // };

  const handleMenuClick = (item: sideBarMenuItem) => {
  if (item.id === "logout") {
    setIsLogoutPopupOpen(true);
    return;
  }
  useNavigateInstance(item.path);
  };

  const handleConfirmLogout = async () => {
    setIsLogoutPopupOpen(false);
    await logout();
    useNavigateInstance("/login", {replace: true})
  }

  const filterNavItem = sideBarMenuItems.filter((item) => {
    if (item.allowedRoles){
      return item.allowedRoles.includes(userRole);
    }
    return true;
  });

  return (
    <div className={`bg-[#16B5A8] w-[350px] h-screen flex flex-col justify-items-center items-center fixed top-0 left-0 z-40 transition-transform duration-300 w-[350px] ${isOpen ? 'translate-x-0' : '-translate-x-full'}`}>
        <SiremunCardLogo/>
        <UserCard icon='healthicons:ui-user-profile-outline'/>
        <hr className='border my-4 w-full'/>
        <div className='w-full'>
          {filterNavItem.map((item) => (
            <SideBarNavItem key={item.id} item={item} onClick={() => handleMenuClick(item)}/>
          ))}
        </div>
        <div className=''>
          <LogoutPopup isOpen={isLogOutPopoutOpen} onClose={() => setIsLogoutPopupOpen(false)} onConfirm={handleConfirmLogout}/>
        </div>
    </div>
  )
}

export default Sidebar