import React from 'react'
import Label from '../../atoms/Label';
import Input from '../../atoms/Input';

interface formProps {
    placeholder?: string;
    namaLabel?: string;
}

const Formfield = ({placeholder, namaLabel}: formProps) => {
  return (
    <div className='py-2'>
        <Label namaLabel={namaLabel}/>
        <Input placeholder={placeholder}/>
    </div>
  )
}

export default Formfield