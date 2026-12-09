import React from 'react'
import Label from '../../../../atoms/Label';
import { Icon } from '@iconify/react';

interface CardSumberImportProps {
  files: File[];
}

const SumberImportCard = ({ files }: CardSumberImportProps) => {
  return (
    <div className='bg-white rounded-xl border border-[#E2E8F0] mt-3'>
        <div className='font-jakarta m-4 pt-3 border-b border-[#E2E8F0] pb-3'>
            <Label namaLabel='Sumber Data Import' classname='font-bold text-[17px]'/>
            <Label namaLabel={`${files.length} file Excel berhasil di import`} classname='text-[13px] text-[#64748B]'/>
        </div>
        <div className='flex flex-col md:flex-row justify-between items-start md:items-center mx-4 md:mx-5 pb-4 gap-4 md:gap-0'>
            <div className='pb-1 md:pb-3 space-y-3 w-full md:w-auto'>
                {files.map((file, index) => (
                    <div key={index} className='flex items-center gap-2.5'>
                        <Icon icon="mdi:file-excel-outline" className='w-8 h-8 text-[#16B5A8] shrink-0'/>
                        <div className='min-w-0'>
                            <Label namaLabel={file.name} classname='truncate block max-w-[220px] sm:max-w-xs md:max-w-none'/>
                            <div className='bg-[#FFFBEB] px-2 py-0.5 rounded-xl inline-block mt-0.5'>
                                <h3 className='font-jakarta font-bold text-[12px] text-[#92400E]'>Belum Dikonfirmasi</h3>
                            </div>
                        </div>
                    </div>
                ))}
            </div>

            <div className='grid grid-cols-2 sm:grid-cols-3 gap-4 w-full md:w-auto md:contents pt-3 border-t border-[#F1F5F9] md:border-none md:pt-0'>
                <div>
                    <Label namaLabel='Periode Remunerasi' classname='font-jakarta text-[12px] text-[#64748B]'/>
                    <Label namaLabel='-' classname='font-jakarta text-[14px] font-bold text-[#475569]'/>
                </div>
                <div>
                    <Label namaLabel='Tanggal Import' classname='font-jakarta text-[12px] text-[#64748B]'/>
                    <Label namaLabel='Perlu Dikonfirmasi' classname='font-jakarta text-[14px] font-bold text-[#475569]'/>
                </div>
                <div className='col-span-2 sm:col-span-1'>
                    <Label namaLabel='Jumlah Data' classname='font-jakarta text-[12px] text-[#64748B]'/>
                    <Label namaLabel='Perlu Dikonfirmasi' classname='font-jakarta text-[14px] font-bold text-[#475569]'/>
                </div>
            </div>
        </div>
    </div>
  )
}

export default SumberImportCard