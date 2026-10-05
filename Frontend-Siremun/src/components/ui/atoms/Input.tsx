import React from 'react'

interface InputProps {
    placeholder?: string;
}

const Input = ({placeholder}: InputProps) => {
  return (
    <div>
        <input type="text" placeholder={placeholder} className='border border-[#17633E] rounded-[10px] w-[300px] py-[9px] bg-white text-sm placeholder:text-[12px] pl-3 leading-none focus:outline-none'/>
    </div>
  )
}

export default Input