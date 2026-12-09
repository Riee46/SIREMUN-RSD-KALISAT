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
    <div className='bg-white mt-5 py-5 rounded-xl font-jakarta border border-[#E2E8F0]'>
        <div className='flex flex-col md:flex-row justify-between mx-4 md:mx-5 items-start md:items-center gap-4 md:gap-0'>
            <div className='flex items-center font-jakarta gap-3'>
                <div className='bg-[#E4F7F3] w-12 h-12 md:w-13 md:h-13 shrink-0 items-center flex justify-center rounded-lg'>
                    <Icon icon={'andrsrxn:stethoscope'} className='text-[#0F766E] w-6 h-6 md:w-7 md:h-7'/>
                </div>
                <div>
                    <Label namaLabel={nama} classname='font-bold text-[18px] md:text-[20px] text-[#0F172A]'/>
                    <Label namaLabel={`Identitas Pegawai • ${profesi}`} classname='text-[#64748B] text-[12px]'/>
                </div>
            </div>
            
            <div className='grid grid-cols-2 gap-3 w-full md:w-auto md:contents pt-3 border-t border-[#F1F5F9] md:border-none md:pt-0'>
                <div>
                    <Label namaLabel='NIP / NIK' classname='text-[#64748B] text-[12px]'/>
                    <Label namaLabel={nikOrNip} classname='font-semibold text-[13px] md:text-base'/>
                </div>
                <div>
                    <Label namaLabel='Status Verifikasi' classname='text-[12px] text-[#64748B]'/>
                    <span className='capitalize font-semibold text-[13px] text-[#0F766E]'>{status}</span>
                </div>
                <div className='col-span-2 md:col-span-1'>
                    <Label namaLabel='Sumber rincian' classname='text-[12px] text-[#64748B]'/>
                    <Label namaLabel={`Rincian Remunerasi • ${nama}`} classname='text-[13px] md:text-base'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardProfileDokter