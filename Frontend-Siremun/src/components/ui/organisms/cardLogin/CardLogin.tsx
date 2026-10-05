import React, { useState } from 'react'
import Formfield from '../../molecules/FormField/Formfield'
import Button from '../../atoms/Button'
import Tautan from '../../atoms/Tautan'
import logoKalisat from '../../../../assets/logorsdkalisat.png'
import ResetPass from '../../../pages/Reset Password/FormResetPassword'

const CardLogin = () => {

    const [rememberMe, setRememberMe] = useState(false) 
    const [tampilanReset, istampilanReset] = useState(false)

    if (tampilanReset) {
        return <ResetPass />
    }

  return (
    <div className=''>
        <div className='justify-center items-center flex flex-col w-full max-w-md mx-auto px-6 py-8'>
            <img src={logoKalisat} alt="logo kalisat" className='w-[120px]'/>
            <h2 className='text-[#17633E] font-bold text-[25px]'>SIREMUN</h2>
            <h4 className='font-light text-[#4E7F6A] text-[13px]'>Sistem Informasi Remunerasi RSD Kalisat</h4>
        </div>
        <Formfield namaLabel='NIP (Nomor Induk Pegawai)' placeholder='Masukkan NIP'/>
        <Formfield namaLabel='Password' placeholder='Masukkan Password'/>
        <div className='flex items-center gap-1 py-[10px]'>
            <input type="checkbox" id='remember' checked={rememberMe} onChange={(e) => setRememberMe(e.target.checked)} className='accent-[#17633E] cursor-pointer'/>
            <span className='text-[#17633E] font-medium text-[12px]'>Ingat saya</span>
        </div>
        <div className='flex flex-col items-end gap-3 mt-'>
            <Button namaBtn='Login'/>
            <Tautan namaTautan='Reset Password?' weightFont='semibold' textSize='text-[12px]' linkTautan='/reset-pass'/>
        </div>
        <hr className='w-full border-t my-4'/>
        <div className='flex justify-center'>
            <Tautan namaTautan='Butuh Bantuan? Hubungi Admin' textSize='text-[12px]'/>
        </div>
    </div>
  )
}

export default CardLogin