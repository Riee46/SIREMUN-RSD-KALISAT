import React from 'react'
import Label from '../../../atoms/Label'

interface DataProps {
  namaLabel?: string;
  dataLabel?: string;
  classname?: string;
  textColor?: string;
}

const CardData = ({
  namaLabel,
  dataLabel,
  classname = 'bg-white border-[#E2E8F0]',
  textColor,
}: DataProps) => {
  return (
    <div className={`border py-3.5 sm:py-4 rounded-xl font-jakarta min-w-0 overflow-hidden ${classname}`}>
      <div className='mx-4 sm:mx-5 min-w-0'>
        <Label namaLabel={namaLabel} classname='font-medium text-[10px] sm:text-[11px] text-[#64748B] leading-snug break-words' />
        <Label
          namaLabel={dataLabel}
          classname={`font-bold text-[16px] sm:text-[18px] text-[#0F172A] leading-snug break-words mt-0.5 ${textColor || ''}`}
        />
      </div>
    </div>
  )
}

export default CardData