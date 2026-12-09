import { Icon } from '@iconify/react';
import React from 'react'
import Label from '../../../../atoms/Label';

interface CardProfileDokterRiwayatProps {
    dataDokter: any;
}

const CardProfileDokterRiwayat = ({dataDokter}: CardProfileDokterRiwayatProps) => {
    if (!dataDokter) return null;

    const namaPeriode = dataDokter.periode?.nama_periode || dataDokter.periode || '-';

    return (
        <div className='bg-[#F0F3FF] rounded-xl min-w-0 overflow-hidden'>
            <div className='font-jakarta p-3.5 sm:p-4 sm:mx-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5 sm:gap-4 min-w-0'>
                <div className='flex items-start sm:items-center gap-3 sm:gap-4 min-w-0 flex-1'>
                    <div className='items-center w-12 h-12 sm:w-15 sm:h-15 bg-[#006A62] flex justify-center text-white rounded-lg shrink-0'>
                        <Icon icon={'andrsrxn:stethoscope'} className='w-7 h-7 sm:w-9 sm:h-9'/>
                    </div>
                    <div className='min-w-0 flex-1'>
                        <Label namaLabel={dataDokter.nama_pegawai || '-'} classname='font-bold text-[15px] sm:text-[16px] text-[#111C2D] leading-snug break-words'/>
                        <Label namaLabel={dataDokter.nip || '-'} classname='text-[11px] sm:text-[12px] text-[#3C4947] break-all sm:break-words mt-0.5'/>
                        <Label namaLabel={dataDokter.profesi || '-'} classname='text-[11px] sm:text-[12px] text-[#3C4947] break-words mt-0.5'/>
                    </div>
                </div>
                <div className='flex items-center gap-2 pt-2.5 sm:pt-0 border-t sm:border-t-0 border-[#DCE4FA] min-w-0 shrink-0'>
                    <Icon icon={'formkit:date'} className='w-4 h-4 sm:w-5 sm:h-5 text-[#475569] shrink-0'/>
                    <div className='min-w-0'>
                        <Label namaLabel='Periode Remunerasi' classname='text-[#6C7A77] text-[10px] sm:text-[11px] font-medium leading-snug'/>
                        <Label namaLabel={namaPeriode} classname='font-semibold text-[13px] sm:text-[14px] text-[#111C2D] leading-snug break-words'/>
                    </div>
                </div>
            </div>
        </div>
    )
}

export default CardProfileDokterRiwayat