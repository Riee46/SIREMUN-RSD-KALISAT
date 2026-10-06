import React from 'react'

interface InputProps {
    placeholder?: string;
    value?: string;
    type?: string;
    name?: string;
    onChange?: (e:React.ChangeEvent<HTMLInputElement>) => void;
}

const Input = ({placeholder, value, type, onChange, name}: InputProps) => {
  return (
    <div className='w-full'>
        <input type={type} onChange={onChange} value={value || ""} placeholder={placeholder} name={name} className='w-full border border-[#17633E] rounded-[10px] py-[9px] bg-white text-sm placeholder:text-[12px] pl-3 leading-none focus:outline-none'/>
    </div>
  )
}

export default Input