import React from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'

const CardReset = () => {
  return (
    <div>
        <div className='text-center'>
            <h1 className='text-[28px] font-semibold text-[#17633E]'>Lupa Password?</h1>
            <h4 className='font-light text-[9px]'>Masukkan No. WhatsApp yang telah terdaftar</h4>
        </div>
        <hr className='mb-6'/>
        <div className=''>
            <Formfield placeholder='Masukkan No. WhatsApp (Ex: 08xxxxxxxx)' namaLabel='No. WhatsApp'/>
            <Button namaBtn='Kirim Kode OTP'/>
        </div>
        <hr className='mt-8'/>
        <div className='text-center text-[12px] mt-5'>
            <Tautan namaTautan='Butuh Bantuan? Hubungi Admin'/>
        </div>
    </div>
  )
}

export default CardReset