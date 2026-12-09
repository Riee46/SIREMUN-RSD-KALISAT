import React from 'react'
import { Icon } from '@iconify/react'
import Label from '../../atoms/Label';
import { useAuth } from '../../../../contexts/AuthContext';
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
    <div className='bg-[#FFFFFF] w-full mt-7 rounded-lg pb-2'>
        <div className='mx-[24px] pt-[24px]'>
            <h4 className={`font-inter text-[#3C4947] text-[12px] font-semibold ${classname}`}>{namaLabel}</h4>
            <div>
                <div>
                    {children}
                </div>
            </div>
        </div>
        {showTautan && (
            <div className='py-2 justify-end flex px-5'>
                <Tautan namaTautan={namaTautan} classname='text-[#006A62] font-inter text-[12px] italic font-semibold' linkTautan={linkTautan}/>
            </div>
        )}
    </div>
  )
}

export default ContainerDB