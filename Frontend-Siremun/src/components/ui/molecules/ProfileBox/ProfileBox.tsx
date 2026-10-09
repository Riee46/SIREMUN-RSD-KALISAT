import React from 'react'
import Label from '../../atoms/Label';

interface ProfileBoxProps {
    namaLabel?: string;
    dataLabel?: string;
}

const ProfileBox = ({namaLabel, dataLabel}: ProfileBoxProps) => {
  return (
    <div className='bg-[#F8D7F0] py-[12px] pt-[16px] rounded-[10px] border'>
        <div className='mx-13 flex justify-between'>
            <Label namaLabel={namaLabel} classname='font-semibold text-[13px]'/>
            <Label namaLabel={dataLabel}/>
        </div>
    </div>
  )
}

export default ProfileBox