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
    <div className='bg-gradient-to-r from-white via-[#F4F9F9] to-[#FDF4F9] flex flex-col sm:flex-row p-4 sm:p-5 gap-4 sm:gap-6 rounded-xl items-start sm:items-center border border-[#F1F5F9]'>
        <div className='bg-[#006A621A] items-center w-14 h-14 sm:w-20 sm:h-20 shrink-0 flex justify-center rounded-xl'>
            <Icon icon={icon || ""} className='w-7 h-7 sm:w-10 sm:h-10 text-[#006A62]'/>
        </div>
        <div className='flex flex-col md:flex-row items-start md:items-center justify-between gap-3 md:gap-8 lg:gap-20 w-full min-w-0'>
            <div className='min-w-0'>
                <h1 className='font-jakarta font-semibold text-[18px] sm:text-[22px] md:text-[24px] text-[#0F172A] break-words'>Selamat Datang, {nama}</h1>
                <Label namaLabel={profesi} classname='font-inter font-regular text-[#3C4947] text-[13px] sm:text-[14px]'/>
                <Label namaLabel={`NIK ${NIK}`} classname='font-inter font-regular text-[#3C4947] text-[13px] sm:text-[14px]'/>
            </div>
            {children && (
                <div className='w-full md:w-auto shrink-0'>
                    {children}
                </div>
            )}
        </div>
    </div>
  )
}

export default WelcomeCardUser