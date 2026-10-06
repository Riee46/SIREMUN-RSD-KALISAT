import React from 'react'
import Profile from '../../atoms/Profile/Profile'
import { Icon } from '@iconify/react'
import ProfileMini from '../../atoms/Profile/Profile'

const Navbar = () => {
  return (
    <div>
        <nav className='flex justify-items-center items-center justify-between border-b-2 pb-3'>
            <div>
                <Icon icon={"iconamoon:menu-burger-horizontal-duotone"} className='w-[40px] h-[40px] cursor-pointer'/>
            </div>
            <ProfileMini/>
        </nav>
    </div>
  )
}

export default Navbar