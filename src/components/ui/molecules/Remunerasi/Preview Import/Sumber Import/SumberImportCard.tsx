import React from 'react'
import Label from '../../../../atoms/Label';
import { Icon } from '@iconify/react';

interface CardSumberImportProps {
  files: File[];
}

const SumberImportCard = ({ files }: CardSumberImportProps) => {
  return (
    <div className='bg-white rounded-xl border border-[#E2E8F0] mt-3 min-w-0'>
        <div className='font-jakarta m-3.5 sm:m-4 pt-2 sm:pt-3 border-b border-[#E2E8F0] pb-3 min-w-0'>
            <Label namaLabel='Sumber Data Import' classname='font-bold text-[15px] sm:text-[17px]'/>
            <Label namaLabel={`${files.length} file Excel berhasil di import`} classname='text-[12px] sm:text-[13px] text-[#64748B]'/>
        </div>
        <div className='flex flex-col lg:flex-row lg:justify-between lg:items-center gap-4 mx-3.5 sm:mx-5 pb-4 lg:pb-0 min-w-0'>
            <div className='pb-1 lg:pb-3 space-y-2.5 sm:space-y-3 min-w-0'>
                {files.map((file, index) => (
                    <div key={index} className='flex items-center gap-2 min-w-0'>
                        <Icon icon="mdi:file-excel-outline" className='w-7 h-7 sm:w-8 sm:h-8 text-[#16B5A8] shrink-0'/>
                        <div className='min-w-0'>
                            <Label namaLabel={file.name} classname='truncate text-[13px] sm:text-[14px]'/>
                            <div className='bg-[#FFFBEB] px-2 py-0.5 sm:px-1 sm:py-1 rounded-xl inline-block lg:block mt-0.5 lg:mt-0'>
                                <h3 className='font-jakarta font-bold text-[11px] sm:text-[12px] text-[#92400E] whitespace-nowrap'>Belum Dikonfirmasi</h3>
                            </div>
                        </div>
                    </div>
                ))}
            </div>
            <div className='grid grid-cols-1 sm:grid-cols-3 lg:flex lg:items-center gap-3 sm:gap-4 lg:gap-8 pt-2 lg:pt-0 border-t lg:border-t-0 border-[#F1F5F9] min-w-0'>
                <div className='min-w-0'>
                    <Label namaLabel='Periode Remunerasi' classname='font-jakarta text-[11px] sm:text-[12px] text-[#64748B]'/>
                    <Label namaLabel='-' classname='font-jakarta text-[13px] sm:text-[14px] font-bold text-[#475569] break-words'/>
                </div>
                <div className='min-w-0'>
                    <Label namaLabel='Tanggal Import' classname='font-jakarta text-[11px] sm:text-[12px] text-[#64748B]'/>
                    <Label namaLabel='Perlu Dikonfirmasi' classname='font-jakarta text-[13px] sm:text-[14px] font-bold text-[#475569] break-words'/>
                </div>
                <div className='min-w-0'>
                    <Label namaLabel='Jumlah Data' classname='font-jakarta text-[11px] sm:text-[12px] text-[#64748B]'/>
                    <Label namaLabel='Perlu Dikonfirmasi' classname='font-jakarta text-[13px] sm:text-[14px] font-bold text-[#475569] break-words'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default SumberImportCard