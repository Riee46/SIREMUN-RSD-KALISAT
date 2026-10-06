import React from 'react'
import SiremunCardLogo from './Molecules/SiremunCardLogo/SiremunCardLogo'
import UserCard from './Molecules/UserCard/UserCard'
import { sideBarMenuItems } from '../../../../Data/SideBarMenu'
import { useAuth } from '../../../../contexts/AuthContext'
import SideBarNavItem from './Molecules/SidebarNavItem/SideBarNavItem'
import { useNavigate } from 'react-router-dom'

const Sidebar = () => {
  const {user} = useAuth();
  const userRole = user?.role || '';
  const { logout } = useAuth();
  const useNavigateInstance = useNavigate()

  const handleMenuClick = async (path: string, id: string) => {
    if (id === "logout") {
      await logout();

      useNavigateInstance('/login', { replace: true });
      return;
    }

    useNavigateInstance(path);
  };

  const filterNavItem = sideBarMenuItems.filter((item) => {
    if (item.allowedRoles){
      return item.allowedRoles.includes(userRole);
    }
    return true;
  });

  return (
    <div className='bg-[#16B5A8] w-[350px] h-screen flex flex-col justify-items-center items-center'>
        <SiremunCardLogo/>
        <UserCard icon='healthicons:ui-user-profile-outline'/>
        <hr className='border my-4 w-full'/>
        <div className='w-full'>
          {filterNavItem.map((item) => (
            <SideBarNavItem key={item.id} item={item} onClick={() => handleMenuClick(item.path, item.id)}/>
          ))}
        </div>
    </div>
  )
}

export default Sidebar