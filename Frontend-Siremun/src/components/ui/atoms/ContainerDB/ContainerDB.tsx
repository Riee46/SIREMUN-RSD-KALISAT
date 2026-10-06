import React from 'react'
import { Icon } from '@iconify/react'
import Label from '../Label';
import { useAuth } from '../../../../contexts/AuthContext';

interface ContainerProps {
    icon?: string;
    icon2?: string;
    namaLabel?: string;
    children?: React.ReactNode;
    classname?: string;
}

const ContainerDB = ({icon, namaLabel, children, icon2, classname} : ContainerProps) => {
    const { user } = useAuth();
  return (
    <div className='bg-[#EE9BD9] w-min-screen h-[250px] mt-8 rounded-xl'>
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
    </div>
  )
}

export default ContainerDB