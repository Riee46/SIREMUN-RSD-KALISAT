import React, { Children, useEffect, useState } from 'react'
import Label from '../../../atoms/Label'
import type { PelayananItem } from '../../../../../services/Dashboard';

interface PelayananProps {
    namaLabel?: string;
    dataPelayanan?: PelayananItem[];
    children?: React.ReactNode;
}


const ContainerPelayanan = ({namaLabel, dataPelayanan, children} : PelayananProps) => {

  return (
    <div>
        <div>
            <Label namaLabel={namaLabel} classname='font-bold text-[14px] text-center'/>
            <div>
                {children}
            </div>
        </div>
    </div>
  )
}

export default ContainerPelayanan