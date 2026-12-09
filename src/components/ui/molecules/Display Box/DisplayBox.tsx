import React from 'react'
import Label from '../../atoms/Label'

interface DisplayBoxProps {
    namaLabel?: string;
    data?: string;
}

const DisplayBox = ({namaLabel, data} : DisplayBoxProps) => {
  return (
    <div className='bg-[#F8FAFC] rounded-lg items-center p-4'>
        <div>
            <Label namaLabel={namaLabel} classname='font-inter text-[#3C4947] font-medium text-[14px]'/>
            <Label namaLabel={data} classname='font-jakarta font-semibold text-[15px]'/>
        </div>
    </div>
  )
}

export default DisplayBox