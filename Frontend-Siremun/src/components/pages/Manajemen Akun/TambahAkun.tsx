import React from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import Label from '../../ui/atoms/Label'
import CardTambahAkun from '../../ui/molecules/Manajemen Akun/CardTambahAkun'

const TambahAkun = () => {
  return (
    <div className='mx-4 md:mx-7 pb-8 font-jakarta'>
        <Navbar/>
        <div>
            <div className='mt-4 md:mt-5'>
                <Label namaLabel='Tambah Akun' classname='font-bold text-[20px] md:text-[24px] text-[#1E293B]'/>
                <Label namaLabel='Daftarkan akun pegawai baru dan tentukan hak aksesnya ke sistem.' classname='text-[13px] md:text-[14px] text-[#64748B]'/>
            </div>
            <div className='mt-5'>
                <CardTambahAkun/>
            </div>
        </div>
    </div>
  )
}

export default TambahAkun