import React from 'react'
import Label from '../../../atoms/Label';

interface cardRemunStatusProps {
    namaCard?: string;
    dataCard?: string | number;
    warnaBg?: string;
    warnaText?: string;
    border?: string;
    onClick?: () => void;
    isActive?: boolean;
    hideLabel?: boolean;
}

const CardStatusRemun = ({namaCard, dataCard, warnaBg, warnaText, border, onClick, isActive, hideLabel}: cardRemunStatusProps) => {
  return (
    <button
      type='button'
      onClick={onClick}
      className={`${warnaBg} w-full min-w-0 overflow-hidden rounded-xl border text-left transition-all duration-200 cursor-pointer
        ${border} 
        ${isActive ? 'ring-4 ring-[#16B5A8]/30 sm:scale-[1.02] shadow-md opacity-100' : 'opacity-65 hover:opacity-100'}`}
    >
      <div className={`flex flex-col items-center justify-center h-full min-h-[82px] sm:min-h-[100px] p-3 sm:p-4 font-jakarta min-w-0 ${warnaText}`}>
          <Label 
            namaLabel={namaCard} 
            classname={`font-bold text-[11px] sm:text-[12px] text-center leading-snug break-words ${hideLabel ? 'text-[12px] sm:text-[14px] my-auto' : ''}`}
          />
          {!hideLabel && (
            <>
              <Label namaLabel={dataCard !== undefined ? String(dataCard) : '0'} classname='font-extrabold text-[18px] sm:text-[20px] mt-1 leading-none tabular-nums'/>
              <Label namaLabel='Pegawai' classname='text-[10px] sm:text-[11px] font-semibold mt-1'/>
            </>
          )}
      </div>
    </button>
  )
}

export default CardStatusRemun