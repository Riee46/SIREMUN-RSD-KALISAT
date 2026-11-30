import React from 'react'
import Label from '../../../atoms/Label'
import { data } from 'react-router-dom';

interface DataProps {
    namaLabel?: string;
    dataLabel?: string;
    classname?: string;
    textColor?: string;
}

const CardData = ({namaLabel, dataLabel, classname ='bg-white border-[#E2E8F0]', textColor}: DataProps) => {
  return (
    <div className={`border py-4 rounded-xl font-jakarta ${classname}`}>
        <div className='mx-5'>
            <Label namaLabel={namaLabel} classname='font-medium text-[11px] text-[#64748B]'/>
            <Label namaLabel={dataLabel} classname={`font-bold text-[18px] text-[#0F172A] ${textColor}`}/>
        </div>
    </div>
  )
}

export default CardData