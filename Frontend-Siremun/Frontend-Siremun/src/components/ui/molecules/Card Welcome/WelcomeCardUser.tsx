import { Icon } from '@iconify/react';
import React from 'react'
import Label from '../../atoms/Label';

interface WelcomeCardProps {
    nama?: string;
    NIK?: string;
    profesi?: string;
    icon?: string;
    children?: React.ReactNode;
}

const WelcomeCardUser = ({nama, NIK, profesi, icon, children}: WelcomeCardProps) => {
  return (
    <div className='bg-gradient-to-r from-white via-[#F4F9F9] to-[#FDF4F9] flex p-4 gap-6 rounded-xl items-center'>
        <div className='bg-[#006A621A] items-center w-20 h-20 flex justify-center rounded-xl'>
            <Icon icon={icon || ""} className='w-10 h-10 text-[#006A62]'/>
        </div>
        <div className='flex items-center justify-between gap-20'>
            <div>
                <h1 className='font-jakarta font-semibold text-[24px]'>Selamat Datang, {nama}</h1>
                <Label namaLabel={profesi} classname='font-inter font-regular text-[#3C4947] text-[14px]'/>
                <Label namaLabel={`NIK ${NIK}`} classname='font-inter font-regular text-[#3C4947] text-[14px]'/>
            </div>
            <div>
                {children}
            </div>
        </div>
    </div>
  )
}

export default WelcomeCardUser