import React from 'react'
import { Icon, replaceIDs } from '@iconify/react';
import Button from '../../../../atoms/Button';
import { useAuth } from '../../../../../../contexts/AuthContext';
import { Navigate, replace, useNavigate } from 'react-router-dom';

interface UserCardProps {
    icon?: string;
}

const UserCard = ({icon}: UserCardProps) => {
    const {user} = useAuth();
  return (
    <div className='bg-[#F0F3FF] mt-[60px] rounded-[10px] px-5 py-5 flex mb-[23px] gap-4'>
        <div className='bg-[#006A62] w-13 h-13 rounded-[25px] items-center flex justify-center'>
            <Icon icon={icon || ""} className='w-5 h-5 text-white'/>
        </div>
        <div className='flex flex-col items-start gap-1'>
            <div className=''>
                <h3 className='font-jakarta font-semibold'>{user?.nama}</h3>
            </div>
            <div className='bg-[#9BF2BB] rounded-xl p-1 px-3'>
                <h4 className='text-[#107145] font-medium font-inter text-[11px]'>{user?.jabatan}</h4>
            </div>
        </div>
    </div>
  )
}

export default UserCard