import React, { useEffect, useState } from 'react'
import Navbar from '../../ui/molecules/Navbar/Navbar'
import { useNavigate, useParams } from 'react-router-dom'
import { Icon } from '@iconify/react'
import Label from '../../ui/atoms/Label'
import { AkunService } from '../../../services/AkunService'
import CardUbahAkun from '../../ui/molecules/Manajemen Akun/CardUbahAkun'

const UbahAkun = () => {
    const { id_akun } = useParams();
    
    return (
    <div className='mx-7 font-jakarta'>
        <Navbar/>
        <div>
            <Label namaLabel='Ubah Akun' classname='font-bold text-[24px] text-[#1E293B]'/>
            <Label namaLabel='Perbarui informasi atau hak akses akun pegawai.' classname='text-[#64748B] text-[14px]'/>
        </div>
        <div>
            <CardUbahAkun/>
        </div>
    </div>
  )
}

export default UbahAkun