import React, { useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'

interface CardResetProps {
    onSubmitPhone: (phone : string) => void; 
}

const CardReset = ({onSubmitPhone}: CardResetProps) => {
    const [phone, setPhone] = useState('');
    const [errorMessage, setErrorMessage] = useState('');

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if(!phone.trim()) {
            setErrorMessage('Nomor Wa wajib diisi!')
            return;
        }

        setErrorMessage('');
        onSubmitPhone(phone);
    }
  return (
    <form onSubmit={handleSubmit}>
        <div className='text-center'>
            <h1 className='text-[28px] font-semibold text-[#17633E]'>Lupa Password?</h1>
            <h4 className='font-light text-[9px]'>Masukkan No. WhatsApp yang telah terdaftar</h4>
        </div>
        <hr className='mb-6'/>
        {errorMessage && (
                <div className='bg-red-50 border border-red-200 text-red-600 px-2.5 py-1.5 rounded-md text-[11px] mb-3 text-center'>
                    {errorMessage}
                </div>
            )}
        <div className=''>
            <Formfield placeholder='Masukkan No. WhatsApp (Ex: 08xxxxxxxx)' namaLabel='No. WhatsApp' value={phone} onChange={(e: React.ChangeEvent<HTMLInputElement>) => setPhone(e.target.value)}/>
            <Button namaBtn='Kirim Kode OTP' type='submit'/>
        </div>
        <hr className='mt-8'/>
        <div className='text-center text-[12px] mt-5'>
            <Tautan namaTautan='Butuh Bantuan? Hubungi Admin'/>
        </div>
    </form>
  )
}

export default CardReset