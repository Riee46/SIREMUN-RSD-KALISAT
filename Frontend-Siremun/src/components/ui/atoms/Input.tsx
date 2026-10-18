import { Icon } from '@iconify/react';
import React from 'react'

interface InputProps {
    placeholder?: string;
    value?: string;
    type?: string;
    name?: string;
    onChange?: (e:React.ChangeEvent<HTMLInputElement>) => void;
    classname?: string;
    icon?: string;
}

const Input = ({placeholder, value, type, onChange, name, classname, icon}: InputProps) => {
  return (
    <div className='w-full flex'>
        <input type={type} onChange={onChange} value={value || ""} placeholder={placeholder} name={name} className={`${classname} w-full border  rounded-[10px] p-4 bg-white text-sm placeholder:text-[12px] leading-none focus:outline-none`}/>
    </div>
  )
}

export default Input