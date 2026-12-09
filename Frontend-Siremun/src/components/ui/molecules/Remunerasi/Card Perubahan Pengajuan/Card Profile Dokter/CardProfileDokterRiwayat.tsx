import { Icon } from '@iconify/react';
import React from 'react'
import Label from '../../../../atoms/Label';

interface CardProfileDokterRiwayatProps {
    dataDokter: any;
}

const CardProfileDokterRiwayat = ({dataDokter}: CardProfileDokterRiwayatProps) => {
    if (!dataDokter) return null;
  return (
    <div className='bg-[#F0F3FF] rounded-xl mt-5'>
        <div className='font-jakarta p-3 md:p-4 flex flex-col md:flex-row justify-between items-start md:items-center gap-3 md:gap-0 mx-2 md:mx-5'>
            <div className='flex items-center gap-3 md:gap-4'>
                <div className='items-center w-12 h-12 md:w-15 md:h-15 shrink-0 bg-[#006A62] flex justify-center text-white rounded-lg'>
                    <Icon icon={'andrsrxn:stethoscope'} className='w-7 h-7 md:w-9 md:h-9'/>
                </div>
                <div>
                    <Label namaLabel={dataDokter.nama_pegawai} classname='font-bold text-[15px] md:text-[16px] text-[#111C2D]'/>
                    <Label namaLabel={dataDokter.nip} classname='text-[12px] text-[#3C4947]'/>
                    <Label namaLabel={dataDokter.profesi} classname='text-[12px] text-[#3C4947]'/>
                </div>
            </div>
            <div className='flex items-center gap-2 pt-2 md:pt-0 border-t md:border-none border-[#DCE3F8] w-full md:w-auto'>
                <Icon icon={'formkit:date'} className='w-5 h-5 shrink-0 text-[#475569]'/>
                <div>
                    <Label namaLabel='Periode Remunerasi' classname='text-[#6C7A77] text-[11px] font-medium'/>
                    <Label namaLabel={dataDokter.periode?.nama_periode} classname='font-semibold text-[13px] md:text-[14px] text-[#111C2D]'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default CardProfileDokterRiwayat