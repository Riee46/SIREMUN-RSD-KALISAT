import React, { useEffect, useState } from 'react'
import CardProfileDokter from './CardProfileDokter';
import { Icon } from '@iconify/react';
import Label from '../../../atoms/Label';
import Input from '../../../atoms/Input';
import Button from '../../../atoms/Button';
import { remunerasiService, DataRemunerasi } from '../../../../../services/RemunerasiService';

interface CardResetRemunProps {
  onCancel?: () => void;
  dataDokter: any[];
  selectedDokterId: number | string;
  idPeriode?: number;
  onSuccess?: () => void;
}

const CardResetRemun = ({ dataDokter, selectedDokterId, onCancel, idPeriode = 0, onSuccess }: CardResetRemunProps) => {
  const dokterTerpilih = dataDokter?.[0] || dataDokter?.find((dokter) => dokter.id === selectedDokterId || dokter.id_pegawai === selectedDokterId)

  const defaultNominal = dokterTerpilih?.total_diterima || 0;

  const [nominal, setNominal] = useState('')
  const [catatan, setCatatan] = useState('')
  const [errorMsg, setErrorMsg] = useState('')
  const [isSuccess, setIsSuccess] = useState(false)
  const [apiData, setApiData] = useState<any>(null)
  const [isLoading, setIsLoading] = useState(false)
  const [isSubmitting, setIsSubmitting] = useState(false)

  const idPegawai = dokterTerpilih?.id_pegawai || dokterTerpilih?.id

  useEffect(() => {
    const fetchData = async () => {
      if (!idPegawai) return;
      
      setIsLoading(true)
      setErrorMsg('')
      
      try {
        const result = await remunerasiService.getRemunerasiById(idPegawai, idPeriode) 
        setApiData(result)
        
        const totalBackend = result?.rincian_remunerasi?.total_diterima;
        const totalFinal = (totalBackend !== undefined && totalBackend !== null) 
          ? totalBackend 
          : defaultNominal;

        setNominal(String(totalFinal))
      } catch (error: any) {
        console.error("Gagal mengambil data remunerasi:", error)
        
        if (error.response?.status === 404) {
          setNominal(String(defaultNominal))
        } else {
          setErrorMsg('Gagal memuat data dari server.')
          setNominal(String(defaultNominal))
        }
      } finally {
        setIsLoading(false)
      }
    }
    fetchData()
  }, [idPegawai, idPeriode, defaultNominal])

  const handleNominalChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value
    if (/^\d*$/.test(value)) {
      setNominal(value)
      setErrorMsg('') 
    }
  }

  const handleSimpan = async () => {
    if (!idPegawai) {
      setErrorMsg('Data dokter tidak ditemukan.')
      return
    }

    if (nominal === '' || isNaN(Number(nominal))) {
      setErrorMsg('Input Nominal Perubahan Harus Berupa Angka')
      return
    }

    if (!catatan || catatan.trim().length < 5) {
      setErrorMsg('Catatan / alasan perubahan wajib diisi minimal 5 karakter sebagai audit.')
      return
    }

    setIsSubmitting(true)
    setErrorMsg('')

    try {
      await DataRemunerasi.resetPerhitungan(idPegawai, {
        id_periode: idPeriode || apiData?.periode?.id_periode || 1,
        total_diterima_baru: Number(nominal),
        alasan_perubahan: catatan.trim(),
      })

      const newTotalValue = Number(nominal)
      const newTotalFormat = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(newTotalValue)
      
      setApiData((prev: any) => ({
        ...prev,
        rincian_remunerasi: {
          ...prev?.rincian_remunerasi,
          total_diterima: newTotalValue,
          total_diterima_format: newTotalFormat
        }
      }))

      setIsSuccess(true)
      
      setTimeout(() => {
        setIsSuccess(false)
        if (onSuccess) {
          onSuccess()
        } else if (onCancel) {
          onCancel()
        }
      }, 1500)

    } catch (error: any) {
      console.error("Gagal menyimpan perubahan:", error)
      setErrorMsg(error.response?.data?.message || 'Gagal menyimpan perubahan ke server.')
    } finally {
      setIsSubmitting(false)
    }
  }

  const formatRp = (angka: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(angka)
  
  const totalFormat = isLoading 
    ? 'Memuat...' 
    : (apiData?.rincian_remunerasi?.total_diterima_format || formatRp(defaultNominal))

  return (
    <div className='min-w-0'>
      <CardProfileDokter dokter={dokterTerpilih || { nama: apiData?.pegawai?.nama_pegawai, nik: apiData?.pegawai?.nip, profesi: apiData?.pegawai?.profesi }} />
      
      {isSuccess && (
        <div className='fixed top-3 left-3 right-3 sm:left-auto sm:top-5 sm:right-5 sm:max-w-md z-50 bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] px-4 sm:px-5 py-2.5 sm:py-3 rounded-lg shadow-lg flex items-center gap-2.5 sm:gap-3'>
          <Icon icon={'codicon:pass-filled'} className='text-lg sm:text-xl shrink-0'/>
          <span className='font-jakarta font-semibold text-[12px] sm:text-[14px] min-w-0 break-words'>Perubahan berhasil disimpan dan dicatat ke audit log!</span>
        </div>
      )}

      <div className='bg-white mt-4 sm:mt-5 py-4 sm:py-5 border border-[#E2E8F0] rounded-xl font-jakarta min-w-0'>
        <div className='mx-4 sm:mx-5 border-[#E2E8F0] pb-4 min-w-0'>
          <div className='flex items-center gap-2.5 sm:gap-3 min-w-0'>
            <div className='w-9 h-9 sm:w-10 sm:h-10 bg-[#EDF9F8] flex items-center justify-center border rounded-lg shrink-0'>
              <Icon icon={'akar-icons:lock-on'} className='w-4 h-4 sm:w-5 sm:h-5'/>
            </div>
            <div className='min-w-0'>
              <Label namaLabel='Perubahan Remunerasi & Penyesuaian Final' classname='text-[#1E293B] font-bold text-[13px] sm:text-[14px] leading-snug break-words' />
            </div>
          </div>

          {errorMsg && (
            <div className='mt-4 sm:mt-5 flex items-start sm:items-center gap-2.5 sm:gap-3 bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-lg min-w-0'>
              <Icon icon={'mdi:alert-circle-outline'} className='text-lg sm:text-xl shrink-0 mt-0.5 sm:mt-0' />
              <span className='text-[12px] sm:text-[13px] font-medium min-w-0 break-words'>{errorMsg}</span>
            </div>
          )}

          <div className='mt-4 sm:mt-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 items-stretch w-full min-w-0'>
            <div className='bg-[#F0F4FA] p-3.5 sm:p-4 rounded-lg flex flex-col justify-between min-w-0'>
              <Label namaLabel='TOTAL AKHIR SAAT INI (SEBELUM PERUBAHAN)' classname='text-[#94A3B8] font-bold text-[10px] sm:text-[12px] leading-snug' />
              <h2 className='text-[17px] sm:text-[20px] font-bold text-[#0F172A] mt-2 break-words'>{totalFormat}</h2>
            </div>
            <div className='flex flex-col min-w-0'>
              <Label namaLabel='Nominal Perubahan / Penyesuaian Sistem (Rp) *' classname='font-semibold text-[13px] sm:text-[15px] mb-1.5 sm:mb-2 leading-snug' />
              <Input classname={`w-full border-none ${errorMsg ? 'ring-1 ring-red-500' : ''}`} bg='bg-[#F0F4FA]' placeholder='Rp 0' value={nominal} onChange={handleNominalChange} />
            </div>
          </div>
          
          <div className='mt-4 sm:mt-5 min-w-0'>
            <Label namaLabel='Catatan Perubahan (Minimal 5 karakter) *' classname='font-semibold text-[12px] sm:text-[13px]'/>
            <Input classname='w-full border-[#E2E8F0] mt-2 sm:mt-3 pb-8 sm:pb-10' placeholder='Masukkan rincian alasan dan catatan perubahan...' value={catatan} onChange={(e) => setCatatan(e.target.value)} />
          </div>
        </div>
        
        <div className='flex flex-col-reverse sm:flex-row gap-2.5 sm:gap-4 mx-4 sm:mx-5 sm:items-end sm:justify-end pt-1'>
          <Button namaBtn='Batal' bg='bg-white border-[#E2E8F0] border' textColor='text-[#475569]' classname='w-full sm:w-auto' onClick={onCancel} disabled={isSubmitting}/>
          <Button 
            namaBtn={isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'} 
            bg={isSubmitting ? 'bg-gray-400' : 'bg-[#16B5A8]'} 
            classname='w-full sm:w-auto'
            onClick={handleSimpan} 
            disabled={isSubmitting}
          />
        </div>
      </div>
    </div>
  )
}

export default CardResetRemun