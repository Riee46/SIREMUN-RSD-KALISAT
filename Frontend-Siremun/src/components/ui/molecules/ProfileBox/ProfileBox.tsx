import React from 'react'
import Label from '../../atoms/Label';
import { Icon } from '@iconify/react';

interface ProfileBoxProps {
    namaLabel?: string;
    dataLabel?: string;
    warnaBg?: string;
    icon?: string;
}

const ProfileBox = ({namaLabel, dataLabel, warnaBg = "bg-[#F8FAFC]", icon}: ProfileBoxProps) => {
  return (
    <div className='font-inter font-semibold'>
      <Label namaLabel={namaLabel} classname='text-[#475569] text-[13px] md:text-[14px]'/>
      <div className={`${warnaBg} p-3.5 md:p-4 rounded-xl border border-[#E2E8F0CC] flex justify-between items-center gap-2 mt-1`}>
        <Label namaLabel={dataLabel} classname='text-[#1E293B] text-[13px] md:text-[15px] break-words'/>
        <Icon icon={icon || ""} className='w-5 h-5 text-[#94A3B8] shrink-0'/>
      </div>
    </div>
  )
}

export default ProfileBox