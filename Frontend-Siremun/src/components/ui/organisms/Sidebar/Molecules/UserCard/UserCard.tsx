import React from 'react'
import { Icon } from '@iconify/react';
import { useAuth } from '../../../../../../contexts/AuthContext';

interface UserCardProps {
    icon?: string;
}

const UserCard = ({icon}: UserCardProps) => {
    const {user} = useAuth();
  return (
    <div className='bg-[#F0F3FF] mt-5 sm:mt-[60px] rounded-[10px] px-4 sm:px-5 py-4 sm:py-5 flex items-center mb-4 sm:mb-[23px] gap-3 sm:gap-4'>
        <div className='bg-[#006A62] w-11 h-11 sm:w-13 sm:h-13 shrink-0 rounded-full items-center flex justify-center'>
            <Icon icon={icon || ""} className='w-5 h-5 text-white'/>
        </div>
        <div className='flex flex-col items-start gap-1 min-w-0'>
            <div className='w-full'>
                <h3 className='font-jakarta font-semibold text-[14px] sm:text-[16px] break-words'>{user?.nama}</h3>
            </div>
            <div className='bg-[#9BF2BB] rounded-xl p-1 px-3'>
                <h4 className='text-[#107145] font-medium font-inter text-[11px]'>{user?.jabatan}</h4>
            </div>
        </div>
    </div>
  )
}

export default UserCard