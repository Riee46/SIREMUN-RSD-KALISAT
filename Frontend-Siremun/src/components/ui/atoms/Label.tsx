import React from 'react'
import { useAuth } from '../../../contexts/AuthContext';

interface labelProps {
    namaLabel?: string | number | React.ReactNode;
    classname?: string;
}

const Label = ({namaLabel, classname='font-medium text-[12px]'}: labelProps) => {
  return (
    <div>
        <h3 className={classname}>{namaLabel}</h3>
    </div>
  )
}

export default Label