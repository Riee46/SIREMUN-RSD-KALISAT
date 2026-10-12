import React from 'react'
import { Icon } from '@iconify/react'
import { useAuth } from '../../../../contexts/AuthContext'
import { NavLink } from 'react-router-dom'

const ProfileMini = () => {
    const { user } = useAuth();

  return (
    <NavLink to={"/Profile"} className='flex justify-items-center items-center gap-[12px] cursor-pointer'>
        <Icon icon={"healthicons:ui-user-profile-outline"} className='w-[60px] h-[60px]'/>
        <div className=''>
            <h2 className='font-regular'>{user?.nama}</h2>
            <h4 className='font-light text-[14px]'>{user?.jabatan}</h4>
        </div>
    </NavLink>
  )
}

export default ProfileMini