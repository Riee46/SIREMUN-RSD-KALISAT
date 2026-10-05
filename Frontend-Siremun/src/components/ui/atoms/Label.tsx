import React from 'react'

interface labelProps {
    namaLabel?: string;
}

const Label = ({namaLabel}: labelProps) => {
  return (
    <div>
        <h3 className='font-medium text-[12px]'>{namaLabel}</h3>
    </div>
  )
}

export default Label