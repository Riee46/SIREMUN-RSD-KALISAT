import React from 'react'
import Label from '../../../atoms/Label'

interface ProfileProps {
    data?: any;
}

const CardProfilDokter = ({data}:ProfileProps) => {
  if (!data) return null;

  const periode = data?.header?.periode || '-'
  const nama = data?.header?.tenaga_medis || data?.identitas_dokter?.nama_dokter || '-'
  const profesi = data?.header?.profesi || data?.identitas_dokter?.profesi || '-'
  const totalDiterima = data?.hasil_akhir?.total_diterima_format || data?.header?.total_diterima_format || '-'

  return (
    <div className='bg-white p-4 sm:p-5 rounded-xl border border-[#E2E8F0] font-jakarta min-w-0 overflow-hidden'>
        <div className='grid grid-cols-1 sm:grid-cols-2 lg:flex lg:items-center lg:mx-5 lg:justify-between gap-3 sm:gap-4 lg:gap-6 min-w-0'>
            <div className='min-w-0 pb-2.5 sm:pb-0 border-b sm:border-b-0 border-[#F1F5F9]'>
                <Label namaLabel='Periode' classname='font-inter text-[11px] sm:text-[12px] text-[#64748B]'/>
                <Label namaLabel={periode} classname='font-bold text-[14px] sm:text-[16px] text-[#0F172A] leading-snug break-words mt-0.5'/>
            </div>
            <div className='min-w-0 pb-2.5 sm:pb-0 border-b sm:border-b-0 border-[#F1F5F9]'>
                <Label namaLabel='Tenaga Medis' classname='font-inter text-[11px] sm:text-[12px] text-[#64748B]'/>
                <Label namaLabel={nama} classname='font-bold text-[14px] sm:text-[16px] text-[#0F172A] leading-snug break-words mt-0.5'/>
            </div>
            <div className='min-w-0 pb-2.5 sm:pb-0 border-b sm:border-b-0 border-[#F1F5F9]'>
                <Label namaLabel='Profesi' classname='font-inter text-[11px] sm:text-[12px] text-[#64748B]'/>
                <Label namaLabel={profesi} classname='font-bold text-[14px] sm:text-[16px] text-[#0F172A] leading-snug break-words mt-0.5'/>
            </div>
            <div className='min-w-0'>
                <Label namaLabel='Total Diterima' classname='font-inter text-[11px] sm:text-[12px] text-[#64748B]'/>
                <Label namaLabel={totalDiterima} classname='font-bold text-[14px] sm:text-[16px] text-[#0F766E] leading-snug break-words mt-0.5'/>
            </div>
        </div>
    </div>
  )
}

export default CardProfilDokter