import React from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import { useParams } from 'react-router-dom'
import Label from '../../ui/atoms/Label'
import CardUbahAkun from '../../ui/molecules/Manajemen Akun/CardUbahAkun'

const UbahAkun = () => {
    const { id_akun } = useParams();
    
    return (
    <div className='mx-4 md:mx-7 pb-8 font-jakarta'>
        <Navbar/>
        <div className='mt-4 md:mt-5'>
            <Label namaLabel='Ubah Akun' classname='font-bold text-[20px] md:text-[24px] text-[#1E293B]'/>
            <Label namaLabel='Perbarui informasi atau hak akses akun pegawai.' classname='text-[#64748B] text-[13px] md:text-[14px]'/>
        </div>
        <div>
            <CardUbahAkun/>
        </div>
    </div>
  )
}

export default UbahAkun