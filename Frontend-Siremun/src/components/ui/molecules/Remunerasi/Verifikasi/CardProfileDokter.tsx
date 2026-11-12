import { Icon } from '@iconify/react';
import React from 'react'
import Label from '../../../atoms/Label';

interface CardProfileDokterProps {
    dokter: any;
}

const CardProfileDokter = ({dokter}: CardProfileDokterProps) => {
  return (
    <div className='bg-white mt-5 py-5 rounded-xl font-jakarta border border-[#E2E8F0]'>
        <div className='flex justify-between mx-5 items-center'>
            <div className='flex items-center font-jakarta gap-3'>
                <div className='bg-[#E4F7F3] w-13 h-13 items-center flex justify-center rounded-lg'>
                    <Icon icon={'andrsrxn:stethoscope'} className='text-[#0F766E] w-7 h-7'/>
                </div>
                <div>
                    <Label namaLabel={dokter.nama} classname='font-bold text-[20px] text-[#0F172A]'/>
                    <Label namaLabel='Identitas placeholder • Dokter Spesialis' classname='text-[#64748B] text-[12px]'/>
                </div>
            </div>
            <div>
                <Label namaLabel='NIK' classname='text-[#64748B] text-[12px]'/>
                <Label namaLabel={dokter.nik} classname='font-semibold '/>
            </div>
            <div>
                <Label namaLabel='Status Verifikasi' classname='text-[12px] text-[#64748B]'/>
                <Label namaLabel={dokter.status}/>
            </div>
            <div>
                <Label namaLabel='Sumber rincian' classname='text-[12px] text-[#64748B]'/>
                <Label namaLabel={`Input Manual & Preview Hasil • ${dokter.nama}`}/>
            </div>
        </div>
    </div>
  )
}

export default CardProfileDokter