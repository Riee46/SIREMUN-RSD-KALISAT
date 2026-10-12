import React from 'react'
import { Icon } from '@iconify/react'
import Label from '../../atoms/Label';
import { useAuth } from '../../../../contexts/AuthContext';
import Tautan from '../../atoms/Tautan';

interface ContainerProps {
    icon?: string;
    icon2?: string;
    namaLabel?: string;
    children?: React.ReactNode;
    classname?: string;
}

const ContainerDB = ({icon, namaLabel, children, icon2, classname} : ContainerProps) => {
  return (
    <div className='bg-[#EE9BD9] w-min-screen mt-7 rounded-xl border'>
        <div className='flex items-center gap-2 mx-2 pt-2'>
            <Icon icon={icon || ""}/>
            <Label namaLabel={namaLabel}/>
        </div>
        <div className='flex justify-items-center items-center gap-10'>
            <Icon icon={icon2 || ""} className='w-[180px] h-[180px] my-4 mx-4'/>
                <div className={classname}>
                    {children}
                </div>
        </div>
        <div className='py-2 justify-end flex px-5'>
            <Tautan namaTautan='Detail Informasi' classname='text-black text-[12px] underline'/>
        </div>
    </div>
  )
}

export default ContainerDB