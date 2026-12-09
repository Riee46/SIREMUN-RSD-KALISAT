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
    <div className='bg-gradient-to-r from-white via-[#F4F9F9] to-[#FDF4F9] flex flex-col sm:flex-row p-4 gap-3.5 sm:gap-6 rounded-xl items-start sm:items-center'>
        <div className='bg-[#006A621A] items-center w-14 h-14 sm:w-20 sm:h-20 flex justify-center rounded-xl shrink-0'>
            <Icon icon={icon || ""} className='w-7 h-7 sm:w-10 sm:h-10 text-[#006A62]'/>
        </div>
        <div className='flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-20 w-full min-w-0'>
            <div className='min-w-0'>
                <h1 className='font-jakarta font-semibold text-[18px] sm:text-[24px] leading-snug break-words'>Selamat Datang, {nama}</h1>
                <Label namaLabel={profesi} classname='font-inter font-regular text-[#3C4947] text-[12px] sm:text-[14px]'/>
                <Label namaLabel={`NIK ${NIK}`} classname='font-inter font-regular text-[#3C4947] text-[12px] sm:text-[14px]'/>
            </div>
            <div>
                {children}
            </div>
        </div>
    </div>
  )
}

export default WelcomeCardUser