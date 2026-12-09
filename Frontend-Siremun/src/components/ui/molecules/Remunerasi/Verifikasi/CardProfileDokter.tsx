import { Icon } from '@iconify/react';
import React from 'react'
import Label from '../../../atoms/Label';

interface CardProfileDokterProps {
    dokter: any;
}

const CardProfileDokter = ({ dokter }: CardProfileDokterProps) => {
  if (!dokter) return null;

  const nama = dokter.nama_pegawai || dokter.nama || 'Dokter';
  const nikOrNip = dokter.nip || dokter.nik || '-';
  const profesi = dokter.profesi || 'Dokter Spesialis';
  const status = (dokter.status_verifikasi || dokter.status || 'belum_diajukan').replace(/_/g, ' ');

  return (
    <div className='bg-white mt-4 sm:mt-5 py-4 sm:py-5 rounded-xl font-jakarta border border-[#E2E8F0] min-w-0 overflow-hidden'>
        <div className='flex flex-col lg:flex-row lg:justify-between mx-4 sm:mx-5 lg:items-center gap-3.5 sm:gap-4 min-w-0'>
            <div className='flex items-start sm:items-center font-jakarta gap-3 min-w-0'>
                <div className='bg-[#E4F7F3] w-10 h-10 sm:w-13 sm:h-13 items-center flex justify-center rounded-lg shrink-0 mt-0.5 sm:mt-0'>
                    <Icon icon={'andrsrxn:stethoscope'} className='text-[#0F766E] w-5 h-5 sm:w-7 sm:h-7'/>
                </div>
                <div className='min-w-0 flex-1'>
                    <Label namaLabel={nama} classname='font-bold text-[16px] sm:text-[20px] text-[#0F172A] leading-snug break-words'/>
                    <Label namaLabel={`Identitas Pegawai • ${profesi}`} classname='text-[#64748B] text-[11px] sm:text-[12px] leading-snug break-words mt-0.5'/>
                </div>
            </div>
            <div className='grid grid-cols-1 sm:grid-cols-3 lg:flex lg:items-center gap-2.5 sm:gap-4 lg:gap-8 pt-3 lg:pt-0 border-t lg:border-t-0 border-[#F1F5F9] min-w-0'>
                <div className='min-w-0'>
                    <Label namaLabel='NIP / NIK' classname='text-[#64748B] text-[11px] sm:text-[12px]'/>
                    <Label namaLabel={nikOrNip} classname='font-semibold text-[13px] sm:text-[14px] break-all sm:break-words'/>
                </div>
                <div className='min-w-0'>
                    <Label namaLabel='Status Verifikasi' classname='text-[11px] sm:text-[12px] text-[#64748B]'/>
                    <span className='capitalize font-semibold text-[12px] sm:text-[13px] text-[#0F766E] block break-words leading-snug'>{status}</span>
                </div>
                <div className='min-w-0'>
                    <Label namaLabel='Sumber rincian' classname='text-[11px] sm:text-[12px] text-[#64748B]'/>
                    <Label namaLabel={`Rincian Remunerasi • ${nama}`} classname='text-[12px] sm:text-[14px] break-words leading-snug'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardProfileDokter