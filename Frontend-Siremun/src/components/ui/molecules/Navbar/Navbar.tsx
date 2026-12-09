import React from 'react'
import { Icon } from '@iconify/react'
import ProfileMini from '../../atoms/Profile/Profile'
import { useSidebar } from '../../../../contexts/SidebarContext'

const Navbar = () => {
  const { toggleSidebar } = useSidebar();
  return (
    <div>
        <nav className='sticky top-0 z-30 h-[56px] md:h-[64px] pb-2 md:pb-3 px-1 md:px-0 flex items-center justify-between gap-2 backdrop-blur bg-[#F8FAFCCC]'>
            <div className='shrink-0'>
                <Icon icon={"iconamoon:menu-burger-horizontal-duotone"} className='w-[32px] h-[32px] md:w-[40px] md:h-[40px] cursor-pointer' onClick={toggleSidebar}/>
            </div>
            <div className='min-w-0'>
                <ProfileMini/>
            </div>
        </nav>
    </div>
  )
}

export default Navbar