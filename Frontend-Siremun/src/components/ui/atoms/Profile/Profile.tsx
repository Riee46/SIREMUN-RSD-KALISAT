import React from 'react'
import { Icon } from '@iconify/react'
import { useAuth } from '../../../../contexts/AuthContext'
import { NavLink } from 'react-router-dom'

const ProfileMini = () => {
    const { user } = useAuth();

  return (
    <NavLink to={"/Profile"} className='flex justify-items-center items-center gap-[12px] cursor-pointer'>
        <div className='font-inter'>
            <h2 className='font-semibold'>{user?.nama}</h2>
            <h4 className=' text-[14px] text-[#3C4947]'>{user?.profesi}</h4>
        </div>
        <Icon icon={"healthicons:ui-user-profile-outline"} className='w-[60px] h-[60px]'/>
    </NavLink>
  )
}

export default ProfileMini