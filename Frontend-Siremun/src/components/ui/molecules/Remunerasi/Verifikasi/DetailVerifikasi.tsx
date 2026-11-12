import React, { useState } from 'react'
import Button from '../../../atoms/Button';
import CardInputManual from '../Input Manual/Card Input Manual/CardInputManual';
import CardProfileDokter from './CardProfileDokter';
import { Icon } from '@iconify/react';
import Label from '../../../atoms/Label';

interface DetailVerifikasiProps {
    onCancel: () => void;
    formManual: any;
    dataDokter: any[];
    selectedDokterId: number;
    onReset?: () => void;
}

const DetailVerifikasi = ({onCancel, formManual, dataDokter, selectedDokterId, onReset }: DetailVerifikasiProps) => {
  const [isSuccess, setIsSuccess] = useState(false)
  const dummyHandleChange = () => {}
  
  const dokterTerpilih = dataDokter?.find((dokter) => dokter.id === selectedDokterId)

  const handleSimpan = () => {
    setIsSuccess(true)
  }

  return (
    <div>
      <CardProfileDokter dokter={dokterTerpilih}/>
      {isSuccess && (
        <div className='bg-[#16B5A8]/5 p-4 mt-5 rounded-xl'>
          <div className='font-jakarta flex gap-4 items-center'>
            <Icon icon={'octicon:verified-24'} className='text-[#16B5A8]'/>
            <Label namaLabel='Hasil Perhitungan Remunerasi Berhasil Diajukan Untuk Verifikasi' classname='text-[#16B5A8] font-bold text-[14px]'/>
          </div>
          <Label namaLabel='Menunggu di verifikasi oleh ketua remunerasi' classname='text-[#0F766E] text-[13px] mx-8'/>
        </div>
      )}
      <CardInputManual form={formManual} handleChange={dummyHandleChange} isReadOnly={true} dataDokter={dokterTerpilih ? [dokterTerpilih] : []} />
      <div className='justify-between flex'>
        <div>
            <Button namaBtn='Kembali ke daftar Verifikasi' icon='akar-icons:arrow-left' bg='bg-white' textColor='text-[#0F766E]' classname='border' onClick={onCancel}/>
        </div>
        <div className='flex gap-3'>
            <Button namaBtn='Reset' icon='carbon:reset' bg='bg-white' classname='border' textColor='text-[#0F766E]' onClick={onReset}/>
            <Button namaBtn='Ajukan Verifikasi' icon='akar-icons:send' bg={isSuccess ? 'bg-gray-400' : 'bg-[#16B5A8]'} onClick={handleSimpan} disabled={isSuccess}/>
        </div>
      </div>
    </div>
  )
}
export default DetailVerifikasi