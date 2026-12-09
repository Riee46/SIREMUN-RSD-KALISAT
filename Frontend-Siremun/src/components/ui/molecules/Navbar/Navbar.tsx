import React from 'react'
import { Icon } from '@iconify/react'
import ProfileMini from '../../atoms/Profile/Profile'
import { useSidebar } from '../../../../contexts/SidebarContext'

const Navbar = () => {
  const { toggleSidebar } = useSidebar();
  return (
    <div>
        <nav className='sticky top-0 z-30 h-[56px] sm:h-[64px] pb-2 sm:pb-3 flex items-center justify-between gap-2 backdrop-blur bg-[#F8FAFCCC]'>
            <div className='shrink-0'>
                <Icon icon={"iconamoon:menu-burger-horizontal-duotone"} className='w-[32px] h-[32px] sm:w-[40px] sm:h-[40px] cursor-pointer' onClick={toggleSidebar}/>
            </div>
            <ProfileMini/>
        </nav>
    </div>
  )
}

export default Navbar