import React from 'react'
import SiremunCardLogo from './Molecules/SiremunCardLogo/SiremunCardLogo'
import UserCard from './Molecules/UserCard/UserCard'
import { sideBarMenuItems } from '../../../../Data/SideBarMenu'

const Sidebar = () => {
  return (
    <div className='bg-[#16B5A8] w-[350px] h-screen flex flex-col justify-items-center items-center'>
        <SiremunCardLogo/>
        <UserCard icon='healthicons:ui-user-profile' nama='Alwin Ghazali' role='Pegawai'/>
        <hr className='border my-4 w-full'/>
        <div>
          
        </div>
    </div>
  )
}

export default Sidebar