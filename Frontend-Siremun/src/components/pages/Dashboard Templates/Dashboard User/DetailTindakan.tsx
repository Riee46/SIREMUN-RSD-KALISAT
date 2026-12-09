import React from 'react'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import Label from '../../../ui/atoms/Label'
import CardInformasiTenagaMedis from '../../../ui/molecules/Dashboard User/Detail Tindakan/CardInformasiTenagaMedis'
import { useAuth } from '../../../../contexts/AuthContext'
import RingkasanTindakan from '../../../ui/molecules/Dashboard User/Detail Tindakan/RingkasanTindakan'

const DetailTindakan = () => {
    const { user } = useAuth();
  return (
    <div className='mx-4 md:mx-7 pb-10 font-jakarta'>
        <Navbar/>
        <div>
            <div className='flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mt-4 md:mt-5'>
                <div>
                    <Label namaLabel='Detail Tindakan' classname='font-semibold text-[20px] md:text-[24px] text-[#111C2D]'/>
                    <Label namaLabel='Rincian tindakan Anda untuk periode berjalan.' classname='text-[13px] md:text-[14px] text-[#3C4947]'/>
                </div>
                <div className='bg-[#E6F5F3] px-3 py-2 rounded-lg shrink-0'>
                    <Label namaLabel='Periode berjalan · Desember 2026' classname='font-semibold text-[12px] text-[#006A62]'/>
                </div>
            </div>
            <div className='mt-5'>
                <CardInformasiTenagaMedis data={user}/>
            </div>
            <div className='mt-5'>
                <RingkasanTindakan/>
            </div>
        </div>
    </div>
  )
}

export default DetailTindakan