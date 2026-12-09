import { Icon } from '@iconify/react';
import React from 'react'
import Label from '../../../../atoms/Label';
import { data } from 'react-router-dom';

interface CardProfileDokterRiwayatProps {
    dataDokter: any;
}

const CardProfileDokterRiwayat = ({dataDokter}: CardProfileDokterRiwayatProps) => {
    if (!dataDokter) return null;
  return (
    <div className='bg-[#F0F3FF] rounded-xl'>
        <div className='font-jakarta p-4 mt-5 justify-between flex mx-5'>
            <div className='flex gap-4'>
                <div className='items-center w-15 h-15 bg-[#006A62] flex justify-center text-white rounded-lg'>
                    <Icon icon={'andrsrxn:stethoscope'} className='w-9 h-9'/>
                </div>
                <div>
                    <Label namaLabel={dataDokter.nama_pegawai} classname='font-bold text-[16px] text-[#111C2D]'/>
                    <Label namaLabel={dataDokter.nip} classname='text-[12px] text-[#3C4947]'/>
                    <Label namaLabel={dataDokter.profesi} classname='text-[12px] text-[#3C4947]'/>
                </div>
            </div>
            <div className='flex items-center gap-2'>
                <Icon icon={'formkit:date'} className='w-5 h-5'/>
                <div>
                    <Label namaLabel='Periode Remunerasi' classname='text-[#6C7A77] text-[11px] font-medium'/>
                    <Label namaLabel={dataDokter.periode?.nama_periode} classname='font-semibold text-[px]'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardProfileDokterRiwayat