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
        <div className='flex justify-between items-center mx-5'>
            <div className= 'pb-3 space-y-3'>
                {files.map((file, index) => (
                    <div key={index} className='flex items-center gap-2'>
                        <Icon icon="mdi:file-excel-outline" className='w-8 h-8 text-[#16B5A8]'/>
                        <div className=''>
                            <Label namaLabel={file.name}/>
                            <div className='bg-[#FFFBEB] px-1 py-1 rounded-xl'>
                                <h3 className='font-jakarta font-bold text-[12px] text-[#92400E]'>Belum Dikonfirmasi</h3>
                            </div>
                        </div>
                    </div>
                ))}
            </div>
            <div>
                <div>
                    <Label namaLabel='Periode Remunerasi' classname='font-jakarta text-[12px] text-[#64748B]'/>
                    <Label namaLabel='-' classname='font-jakarta text-[14px] font-bold text-[#475569]'/>
                </div>
            </div>
            <div>
                <Label namaLabel='Tanggal Import' classname='font-jakarta text-[12px] text-[#64748B]'/>
                <Label namaLabel='Perlu Dikonfirmasi' classname='font-jakarta text-[14px] font-bold text-[#475569]'/>
            </div>
            <div>
                <Label namaLabel='Jumlah Data' classname='font-jakarta text-[12px] text-[#64748B]'/>
                <Label namaLabel='Perlu Dikonfirmasi' classname='font-jakarta text-[14px] font-bold text-[#475569]'/>
            </div>
        </div>
    </div>
  )
}

export default SumberImportCard