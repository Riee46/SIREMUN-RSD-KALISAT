import React from 'react'
import { Icon } from '@iconify/react';

interface LabelProps {
    namaBtn?: string;
    bg?: string;
    textColor?: string;
    type?: "button" | "submit" | "reset";
    disabled?: boolean;
    onClick?: () => void;
    classname?: string;
    icon?: string;
}

const Button = ({namaBtn, classname, icon, bg = 'bg-[#17633E]', textColor = 'text-white', type = 'submit', disabled = false, onClick}: LabelProps) => {
  return (
    <div className={`${bg} w-full flex items-center rounded-lg p-1 border gap-1`}>
      <Icon icon={icon || ""}/>
      <button onClick={onClick} className={`${classname} w-full block h-[30px] font-semibold ${bg} ${textColor} rounded-lg text-[#FFFF] items-center flex justify-center text-[12px]`}>{namaBtn}</button>
    </div>
  )
}

export default Button