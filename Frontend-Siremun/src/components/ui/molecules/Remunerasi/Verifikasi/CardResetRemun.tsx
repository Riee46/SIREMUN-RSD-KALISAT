import React, { useEffect, useState } from 'react'
import CardProfileDokter from './CardProfileDokter';
import { Icon } from '@iconify/react';
import Label from '../../../atoms/Label';
import Input from '../../../atoms/Input';
import Button from '../../../atoms/Button';
import { remunerasiService } from '../../../../../services/RemunerasiService';

interface CardResetRemunProps {
  onCancel?: () => void;
  dataDokter: any[];
  selectedDokterId: number;
}

const CardResetRemun = ({ dataDokter, selectedDokterId, onCancel }: CardResetRemunProps) => {
  const dokterTerpilih = dataDokter?.find((dokter) => dokter.id === selectedDokterId)

  const [nominal, setNominal] = useState('')
  const [catatan, setCatatan] = useState('')
  const [errorMsg, setErrorMsg] = useState('')
  const [isSuccess, setIsSuccess] = useState(false)
  const [apiData, setApiData] = useState<any>(null)
  const [isLoading, setIsLoading] = useState(false)

  useEffect(() => {
    const fetchData = async () => {
      if (!dokterTerpilih) return;
      
      setIsLoading(true)
      try {
        const result = await remunerasiService.getRemunerasiById(dokterTerpilih.nik) 
        setApiData(result)
      } catch (error) {
        console.error("Gagal mengambil data remunerasi:", error)
        setErrorMsg('Gagal memuat data dari server.')
      } finally {
        setIsLoading(false)
      }
    }
    fetchData()
  }, [dokterTerpilih])


  const handleNominalChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value
    if (/^\d*$/.test(value)) {
      setNominal(value)
      setErrorMsg('') 
    }
  }

  const handleSimpan = () => {
    if (!nominal || Number(nominal) === 0) {
      setErrorMsg('Input Nominal Perubahan Harus Berupa Angka')
      return
    }

    setErrorMsg('')
    setIsSuccess(true)
    setTimeout(() => {setIsSuccess(false)
    if (onCancel) onCancel()}, 3000)
  }

  return (
    <div>
      <CardProfileDokter dokter={dokterTerpilih} />
      
      {isSuccess && (
        <div className='fixed top-5 right-5 z-50 bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] px-5 py-3 rounded-lg shadow-lg flex items-center gap-3'>
          <Icon icon={'codicon:pass-filled'} className='text-xl'/>
          <span className='font-jakarta font-semibold text-[14px]'>Perubahan berhasil disimpan!</span>
        </div>
      )}

      <div className='bg-white mt-5 py-5 border-[#E2E8F0] rounded-xl font-jakarta'>
        <div className='mx-5 border-[#E2E8F0] pb-4'>
          <div className='flex items-center gap-3'>
            <div className='w-10 h-10 bg-[#EDF9F8] flex items-center justify-center border rounded-lg'><Icon icon={'akar-icons:lock-on'} /></div>
            <div><Label namaLabel='Perubahan Remunerasi & Penyesuaian Final' classname='text-[#1E293B] font-bold text-[14px]' /></div>
          </div>

          {errorMsg && (
            <div className='mt-5 flex items-center gap-3 bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-4 py-3 rounded-lg'>
              <Icon icon={'mdi:alert-circle-outline'} className='text-xl' />
              <span className='text-[13px] font-medium'>{errorMsg}</span>
            </div>
          )}

          <div className='mt-5 grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch w-full'>
            <div className='bg-[#F0F4FA] p-4 rounded-lg flex flex-col justify-between'>
              <Label namaLabel='TOTAL AKHIR SAAT INI (SEBELUM PERUBAHAN)' classname='text-[#94A3B8] font-bold text-[12px]' />
              <h2 className='text-[20px] font-bold text-[#0F172A] mt-2'>Rp 32.160.000</h2>
            </div>
            <div className='flex flex-col'>
              <Label namaLabel='Nominal Perubahan / Penyesuaian Sistem (Rp) *' classname='font-semibold text-[15px] mb-2' />
              <Input classname={`w-full border-none ${errorMsg ? 'ring-1 ring-red-500' : ''}`} bg='bg-[#F0F4FA]' placeholder='Rp 0' value={nominal} onChange={handleNominalChange} />
            </div>
          </div>
          
          <div className='mt-5'>
            <Label namaLabel='Catatan Perubahan *'/>
            <Input classname='w-full border-[#E2E8F0] mt-3 pb-10' placeholder='Masukkan rincian catatan perubahan...' value={catatan} onChange={(e) => setCatatan(e.target.value)} />
          </div>
        </div>
        
        <div className='flex gap-4 mx-5 items-end justify-end'>
          <Button namaBtn='Batal' bg='bg-white border-[#E2E8F0] border' textColor='text-[#475569]' onClick={onCancel}/>
          <Button namaBtn='Simpan Perubahan' bg='bg-[#16B5A8]' onClick={handleSimpan}/>
        </div>
      </div>
    </div>
  )
}

export default CardResetRemun