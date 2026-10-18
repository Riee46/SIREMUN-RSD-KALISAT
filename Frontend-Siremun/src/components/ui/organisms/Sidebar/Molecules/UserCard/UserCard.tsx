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
    <div className='bg-[#F0F3FF] mt-[60px] rounded-[10px] px-5 py-5 flex mb-[23px]'>
        <Icon icon={icon || ""} className='w-[70px] h-[50px]'/>
        <div className='flex flex-col items-center'>
            <div className=''>
                <h3 className='font-jakarta font-semibold'>{user?.nama}</h3>
            </div>
            <div className='bg-[#9BF2BB] rounded-xl p-1'>
                <h4 className='text-[#107145] font-medium font-inter text-[11px]'>{user?.jabatan}</h4>
            </div>
        </div>
    </div>
  )
}

export default UserCard