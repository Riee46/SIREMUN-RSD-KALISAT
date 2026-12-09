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
        <div className='bg-[#006A62] w-13 h-13 rounded-[25px] items-center flex justify-center'>
          <Icon icon={"ant-design:user-outlined"} className='w-[30px] h-[30px] text-white'/>
        </div>
    </NavLink>
  )
}

export default ProfileMini