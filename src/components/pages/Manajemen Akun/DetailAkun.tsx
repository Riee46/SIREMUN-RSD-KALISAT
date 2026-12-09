import React from 'react'
import { useParams } from 'react-router-dom';
import Navbar from '../../ui/molecules/Navbar/Navbar';
import Label from '../../ui/atoms/Label';
import CardDetailAkun from '../../ui/molecules/Manajemen Akun/CardDetailAkun';

const DetailAkun = () => {
    const { id_akun } = useParams();
  return (
    <div className='mx-7 font-jakarta'>
        <Navbar/>
        <div className='mt-5'>
            <Label namaLabel='Detail Akun' classname='font-bold text-[24px] text-[#1E293B]'/>
            <Label namaLabel='Informasi akun dan hak akses pegawai yang terdaftar di sistem.' classname='text-[14px] text-[#64748B]'/>
        </div>
        <div className='mt-5'>
            <CardDetailAkun/>
        </div>
    </div>
  )
}

export default DetailAkun