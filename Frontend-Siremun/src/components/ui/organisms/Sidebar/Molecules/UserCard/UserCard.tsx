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
    <div className='bg-[#89C5C0] mt-[60px] rounded-[10px] px-5 py-5'>
        <div className='flex justify-items-center items-center'>
            <Icon icon={icon || ""} className='w-[70px] h-[50px]'/>
            <div className='font-bold text-[12px] text-center'>
                <h3>Welcome, {user?.nama}</h3>
                <h4 className='text-[#5D6665] font-medium'>{user?.role}</h4>
            </div>
        </div>
    </div>
  )
}

export default UserCard