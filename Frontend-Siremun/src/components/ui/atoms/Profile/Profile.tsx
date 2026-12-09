import React from 'react'
import { Icon } from '@iconify/react'
import { useAuth } from '../../../../contexts/AuthContext'
import { NavLink } from 'react-router-dom'

const ProfileMini = () => {
    const { user } = useAuth();

  return (
    <NavLink to={"/Profile"} className='flex items-center justify-end gap-2.5 sm:gap-[12px] cursor-pointer min-w-0'>
        <div className='font-inter text-right min-w-0'>
            <h2 className='font-semibold text-[13px] sm:text-[16px] text-[#0F172A] truncate max-w-[120px] sm:max-w-none'>{user?.nama}</h2>
            <h4 className='text-[11px] sm:text-[14px] text-[#3C4947] truncate max-w-[120px] sm:max-w-none'>{user?.profesi}</h4>
        </div>
        <div className='bg-[#006A62] w-10 h-10 sm:w-13 sm:h-13 shrink-0 rounded-full items-center flex justify-center'>
          <Icon icon={"ant-design:user-outlined"} className='w-[22px] h-[22px] sm:w-[30px] sm:h-[30px] text-white'/>
        </div>
    </NavLink>
  )
}

export default ProfileMini