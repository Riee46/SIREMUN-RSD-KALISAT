import React, { useState } from 'react'
import Button from '../../../atoms/Button';
import CardInputManual from '../Input Manual/Card Input Manual/CardInputManual';
import CardProfileDokter from './CardProfileDokter';
import { Icon } from '@iconify/react';
import Label from '../../../atoms/Label';
import { DataRemunerasi } from '../../../../../services/RemunerasiService';

interface DetailVerifikasiProps {
    onCancel: () => void;
    formManual: any;
    dataDokter: any[];
    selectedDokterId: number | string;
    idPeriode: number;
    onReset?: () => void;
    onSuccess?: () => void;
}

const DetailVerifikasi = ({onCancel, formManual, dataDokter, selectedDokterId, idPeriode, onReset, onSuccess }: DetailVerifikasiProps) => {
  const [isSuccess, setIsSuccess] = useState(false)
  const [isLoading, setIsLoading] = useState(false)
  const dummyHandleChange = () => {}
  
  const dokterTerpilih = dataDokter?.[0] || dataDokter?.find((dokter) => dokter.id === selectedDokterId || dokter.id_pegawai === selectedDokterId)

  const handleSimpan = async () => {
    if (!dokterTerpilih) return;

    setIsLoading(true)

    try {
      const currentForm = formManual[`dokter_${selectedDokterId}`] || formManual[`dokter_${dokterTerpilih.id}`] || {}

      const payload = {
        id_periode: idPeriode,
        ajukan_langsung: true,
        items: [
          {
            id_pegawai: dokterTerpilih.id_pegawai || dokterTerpilih.id,
            igd_shift: Number(currentForm.shiftIgd) || 0,
            igd_ada_internsip: currentForm.kondisiJaga === 'Ada internship',
            eracs_tindakan: Number(currentForm.eracs) || 0,
            xray_pasien: Number(currentForm.xray) || 0,
            usg_pasien: Number(currentForm.usg) || 0,
            patologi_tindakan: Number(currentForm.patologi) || 0,
            eko_pasien: Number(currentForm.ekokardiografi) || 0,
            operasi_mata_tindakan: Number(currentForm.operasiMata) || 0,
            nominal_penyesuaian: Number(currentForm.penyesuaianNominal) || 0,
            alasan_penyesuaian: currentForm.penyesuaianAlasan || ""
          }
        ]
      }

      await DataRemunerasi.simpanPerhitungan(payload)
      
      setIsSuccess(true)

      if (onSuccess) {
        onSuccess()
      }

    } catch (error) {
      console.error("Gagal menyimpan perhitungan", error)
      alert("Gagal mengajukan verifikasi. Silakan coba lagi.")
    } finally {
      setIsLoading(false)
    }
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
            <Button 
              namaBtn={isLoading ? 'Menyimpan...' : 'Ajukan Verifikasi'} 
              icon='akar-icons:send' 
              bg={isSuccess || isLoading ? 'bg-gray-400' : 'bg-[#16B5A8]'} 
              onClick={handleSimpan} 
              disabled={isSuccess || isLoading}
            />
        </div>
      </div>
    </div>
  )
}
export default DetailVerifikasi