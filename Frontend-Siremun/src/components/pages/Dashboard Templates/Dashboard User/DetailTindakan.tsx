import React from 'react'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import Label from '../../../ui/atoms/Label'
import CardInformasiTenagaMedis from '../../../ui/molecules/Dashboard User/Detail Tindakan/CardInformasiTenagaMedis'
import { useAuth } from '../../../../contexts/AuthContext'
import RingkasanTindakan from '../../../ui/molecules/Dashboard User/Detail Tindakan/RingkasanTindakan'

const DetailTindakan = () => {
    const { user } = useAuth();
  return (
    <div className='mx-7 font-jakarta'>
        <Navbar/>
        <div>
            <div className='flex justify-between items-center'>
                <div className='mt-5'>
                    <Label namaLabel='Detail Tindakan' classname='font-semibold text-[24px] text-[#111C2D]'/>
                    <Label namaLabel='Rincian tindakan Anda untuk periode berjalan.' classname='text-[14px] text-[#3C4947]'/>
                </div>
                <div className='bg-[#E6F5F3] p-2 rounded-lg'>
                    <Label namaLabel='Periode berjalan · {Desember 2026}' classname='font-semibold text-[12px] text-[#006A62]'/>
                </div>
            </div>
            <div>
                <CardInformasiTenagaMedis data={user}/>
            </div>
            <div>
                <RingkasanTindakan/>
            </div>
        </div>
    </div>
  )
}

export default DetailTindakan