import React from 'react'
import { Icon } from '@iconify/react';
import Button from '../../../../atoms/Button';

interface UserCardProps {
    nama?: string;
    icon?: string;
    role?: string;
}

const UserCard = ({nama, icon, role}: UserCardProps) => {
  return (
    <div className='bg-[#89C5C0] mt-[60px] rounded-[10px] px-5 py-5'>
        <div className='flex justify-items-center items-center'>
            <Icon icon={icon || ""} className='w-[70px] h-[50px]'/>
            <div className='font-bold text-[12px] text-center'>
                <h3>Welcome, {nama}</h3>
                <h4>{role}</h4>
                <div>
                    <Button namaBtn='Ganti Akun' bg='bg-[#16B5A8]' textColor='text-black'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default UserCard