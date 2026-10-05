import React from 'react'

interface LabelProps {
    namaBtn?: string;
    bg?: string;
    textColor?: string;
}

const Button = ({namaBtn, bg = 'bg-[#17633E]', textColor = 'text-white'}: LabelProps) => {
  return (
    <div className='w-full'>
        <a href="" className={`block h-[30px] font-semibold ${bg} ${textColor} rounded-lg text-[#FFFF] items-center flex justify-center text-[12px]`}>{namaBtn}</a>
    </div>
  )
}

export default Button