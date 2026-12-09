import React from 'react'
import { Icon } from '@iconify/react';
import { useAuth } from '../../../../../../contexts/AuthContext';

interface UserCardProps {
    icon?: string;
}

const UserCard = ({icon}: UserCardProps) => {
    const {user} = useAuth();
  return (
    <div className='bg-[#F0F3FF] mt-4 md:mt-[60px] rounded-[10px] px-4 md:px-5 py-4 md:py-5 flex items-center mb-4 md:mb-[23px] gap-3 md:gap-4 min-w-0'>
        <div className='bg-[#006A62] w-11 h-11 md:w-13 md:h-13 rounded-full md:rounded-[25px] items-center flex justify-center shrink-0'>
            <Icon icon={icon || ""} className='w-5 h-5 text-white'/>
        </div>
        <div className='flex flex-col items-start gap-1 min-w-0'>
            <div className='w-full min-w-0'>
                <h3 className='font-jakarta font-semibold text-[14px] md:text-[16px] truncate'>{user?.nama}</h3>
            </div>
            <div className='bg-[#9BF2BB] rounded-xl p-1 px-3 max-w-full'>
                <h4 className='text-[#107145] font-medium font-inter text-[11px] truncate'>{user?.jabatan}</h4>
            </div>
        </div>
    </div>
  )
}

export default UserCard