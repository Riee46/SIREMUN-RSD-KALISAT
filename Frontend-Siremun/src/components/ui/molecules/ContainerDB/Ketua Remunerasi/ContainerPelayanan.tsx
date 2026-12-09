import React from 'react'
import Label from '../../../atoms/Label'
import type { PelayananItem } from '../../../../../services/Dashboard';

interface PelayananProps {
    namaLabel?: string;
    dataPelayanan?: PelayananItem[];
    children?: React.ReactNode;
}

const ContainerPelayanan = ({namaLabel, children} : PelayananProps) => {
  return (
    <div className='min-w-0'>
        <div>
            <Label namaLabel={namaLabel} classname='font-bold text-[13px] sm:text-[14px]'/>
            <div>
                {children}
            </div>
        </div>
    </div>
  )
}

export default ContainerPelayanan