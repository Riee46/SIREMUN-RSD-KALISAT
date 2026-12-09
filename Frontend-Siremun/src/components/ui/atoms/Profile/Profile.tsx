import React from 'react'
import { Icon } from '@iconify/react'
import { useAuth } from '../../../../contexts/AuthContext'
import { NavLink } from 'react-router-dom'

const ProfileMini = () => {
    const { user } = useAuth();

  return (
    <NavLink to={"/Profile"} className='flex items-center justify-end gap-[8px] sm:gap-[12px] min-w-0 cursor-pointer'>
        <div className='font-inter text-right min-w-0'>
            <h2 className='font-semibold text-[13px] sm:text-[16px] leading-tight truncate max-w-[140px] sm:max-w-[240px]'>{user?.nama}</h2>
            <h4 className='text-[11px] sm:text-[14px] text-[#3C4947] leading-tight truncate max-w-[140px] sm:max-w-[240px]'>{user?.profesi}</h4>
        </div>
        <div className='bg-[#006A62] w-10 h-10 sm:w-13 sm:h-13 rounded-full sm:rounded-[25px] items-center flex justify-center shrink-0'>
          <Icon icon={"ant-design:user-outlined"} className='w-[20px] h-[20px] sm:w-[30px] sm:h-[30px] text-white'/>
        </div>
    </NavLink>
  )
}

export default ProfileMini