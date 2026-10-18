import React from 'react'
import Label from '../../atoms/Label';
import Input from '../../atoms/Input';
import { Icon } from '@iconify/react';

interface formProps {
    placeholder?: string;
    namaLabel?: string;
    value?: string;
    type?: string;
    onChange?: (e:React.ChangeEvent<HTMLInputElement>) => void;
    name?: string;
    classname?: string;
    icon?: string;
}

const Formfield = ({placeholder, namaLabel, value, type, onChange, classname, icon}: formProps) => {
  return (
    <div className='font-inter'>
        <Label namaLabel={namaLabel} classname='font-semibold text-[#475569] text-[13px]'/>
        <Input placeholder={placeholder} value={value} type={type} onChange={onChange} name='name' classname={classname} icon={icon}/>
    </div>
  )
}

export default Formfield