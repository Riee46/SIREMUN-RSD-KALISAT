import React from 'react'
import Label from '../../atoms/Label';
import Tautan from '../../atoms/Tautan';

interface ContainerProps {
    namaLabel?: string;
    namaTautan?: string;
    linkTautan?: string;
    showTautan?: boolean;
    dataApi?: string;
    children?: React.ReactNode;
    classname?: string;
}

const ContainerDB = ({namaLabel, namaTautan, linkTautan, showTautan = true, classname, children} : ContainerProps) => {
  return (
    <div className='bg-[#FFFFFF] w-full mt-5 sm:mt-7 rounded-lg pb-2 border border-[#F1F5F9]'>
        <div className='mx-4 sm:mx-[24px] pt-4 sm:pt-[24px]'>
            <h4 className={`font-inter text-[#3C4947] text-[11px] sm:text-[12px] font-semibold ${classname}`}>{namaLabel}</h4>
            <div>
                <div>
                    {children}
                </div>
            </div>
        </div>
        {showTautan && (
            <div className='py-2 justify-end flex px-4 sm:px-5'>
                <Tautan namaTautan={namaTautan} classname='text-[#006A62] font-inter text-[12px] italic font-semibold' linkTautan={linkTautan}/>
            </div>
        )}
    </div>
  )
}

export default ContainerDB