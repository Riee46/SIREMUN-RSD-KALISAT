import React from 'react'
import Label from '../../atoms/Label';
import Formfield from '../FormField/Formfield';

interface ProfileBoxProps {
    namaLabel?: string;
    dataLabel?: string;
}

const ProfileBox2 = ({namaLabel, dataLabel}: ProfileBoxProps) => {
  return (
    <div className='bg-[#F8D7F0] py-[12px] pt-[20px] rounded-[10px] border'>
        <div className='mx-4 md:mx-13 flex justify-between flex-col gap-0.5'>
            <Label namaLabel={namaLabel} classname='font-semibold text-[11px] md:text-[12px] text-[#5D6665]'/>
            <Label namaLabel={dataLabel} classname='font-medium text-[14px] md:text-[15px] break-words'/>
        </div>
    </div>
  )
}

export default ProfileBox2