import { Icon } from '@iconify/react';
import React from 'react'

interface InputProps {
    placeholder?: string;
    value?: string;
    type?: string;
    name?: string;
    onChange?: (e: React.ChangeEvent<HTMLInputElement>) => void;
    classname?: string;
    icon?: string;
    disabled?: boolean;
    bg?: string;
}

const Input = ({ placeholder, value, type, onChange, name, classname, icon, disabled, bg ='bg-white' }: InputProps) => {
  return (
    <div className='relative w-full flex items-center'>
        {icon && (
            <div className='absolute left-4 flex items-center justify-center pointer-events-none'>
                <Icon icon={icon} className='w-5 h-5 text-gray-400' />
            </div>
        )}
        
        <input 
            type={type} 
            onChange={onChange} 
            value={value || ""} 
            placeholder={placeholder} 
            name={name} 
            disabled={disabled}
            className={`w-full border rounded-[10px] p-4 ${icon ? 'pl-11' : ''} ${bg} text-sm font-inter placeholder:text-[12px] leading-none focus:outline-none disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed ${classname}`}
        />
    </div>
  )
}

export default Input