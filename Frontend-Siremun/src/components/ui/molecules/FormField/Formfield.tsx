import React from 'react'
import Label from '../../atoms/Label';
import Input from '../../atoms/Input';

interface formProps {
    placeholder?: string;
    namaLabel?: string;
    value?: string;
    type?: string;
    onChange?: (e:React.ChangeEvent<HTMLInputElement>) => void;
    name?: string;
}

const Formfield = ({placeholder, namaLabel, value, type, onChange, name}: formProps) => {
  return (
    <div className='py-2'>
        <Label namaLabel={namaLabel}/>
        <Input placeholder={placeholder} value={value} type={type} onChange={onChange} name='name'/>
    </div>
  )
}

export default Formfield