import React from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'

const CardOtp = () => {
  return (
    <div>
        <div className='text-center'>
            <h1 className='text-[28px] font-semibold text-[#17633E]'>Kode OTP</h1>
            <h4 className='font-light text-[9px]'>Masukkan Kode OTP Yang Telah Terkirim</h4>
        </div>
        <hr className='mb-6'/>
        <div className=''>
            <Formfield placeholder='Masukkan KOde OTP' namaLabel='KOde OTP'/>
            <Button namaBtn='Verifikasi'/>
        </div>
        <hr className='mt-8'/>
        <div className='text-center text-[12px] mt-5'>
            <Tautan namaTautan='Butuh Bantuan? Hubungi Admin'/>
        </div>
    </div>
  )
}

export default CardOtp