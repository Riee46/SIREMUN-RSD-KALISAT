import React from 'react'
import Navbar from '../../../ui/molecules/Navbar/Navbar'
import Label from '../../../ui/atoms/Label'
import CardInformasiTenagaMedis from '../../../ui/molecules/Dashboard User/Detail Tindakan/CardInformasiTenagaMedis'
import { useAuth } from '../../../../contexts/AuthContext'
import RingkasanTindakan from '../../../ui/molecules/Dashboard User/Detail Tindakan/RingkasanTindakan'

const DetailTindakan = () => {
    const { user } = useAuth();
  return (
    <div className='mx-3 sm:mx-7 font-jakarta pb-8 sm:pb-0 min-w-0'>
        <Navbar/>
        <div className='min-w-0'>
            <div className='flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 sm:gap-4'>
                <div className='mt-3 sm:mt-5 min-w-0'>
                    <Label namaLabel='Detail Tindakan' classname='font-semibold text-[20px] sm:text-[24px] text-[#111C2D]'/>
                    <Label namaLabel='Rincian tindakan Anda untuk periode berjalan.' classname='text-[13px] sm:text-[14px] text-[#3C4947]'/>
                </div>
                <div className='bg-[#E6F5F3] p-2 rounded-lg self-start sm:self-auto shrink-0'>
                    <Label namaLabel='Periode berjalan · {Desember 2026}' classname='font-semibold text-[11px] sm:text-[12px] text-[#006A62]'/>
                </div>
            </div>
            <div className='mt-3 sm:mt-0 min-w-0'>
                <CardInformasiTenagaMedis data={user}/>
            </div>
            <div className='mt-3 sm:mt-0 min-w-0'>
                <RingkasanTindakan/>
            </div>
        </div>
    </div>
  )
}

export default DetailTindakan