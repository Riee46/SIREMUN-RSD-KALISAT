import React from 'react'
import Label from '../../../atoms/Label';

interface cardRemunStatusProps {
    namaCard?: string;
    dataCard?: string;
    warnaBg?: string;
    warnaText?: string;
    border?: string;
    onClick?: () => void;
    isActive?: boolean;
    hideLabel?: boolean;
}

const CardStatusRemun = ({namaCard, dataCard, warnaBg, warnaText, border, onClick, isActive, hideLabel}: cardRemunStatusProps) => {
  return (
    <div 
      onClick={onClick}
      className={`${warnaBg} w-full rounded-xl border transition-all duration-200 cursor-pointer
        ${border} 
        ${isActive ? 'ring-4 ring-[#16B5A8]/30 scale-[1.02] shadow-md' : 'opacity-60 hover:opacity-100'}`}
    >
      <div className={`flex flex-col items-center justify-center h-full min-h-[88px] md:min-h-[100px] p-3 md:p-4 font-jakarta ${warnaText}`}>
          <Label 
            namaLabel={namaCard} 
            classname={`font-bold text-[11px] md:text-[12px] text-center ${hideLabel ? 'text-[13px] md:text-[14px] my-auto' : ''}`}
          />
          {!hideLabel && (
            <>
              <Label namaLabel={dataCard} classname='font-extrabold text-[18px] md:text-[20px] mt-1'/>
              <Label namaLabel='Pegawai' classname='text-[10px] md:text-[11px] font-semibold mt-0.5 md:mt-1'/>
            </>
          )}
      </div>
    </div>
  )
}

export default CardStatusRemun