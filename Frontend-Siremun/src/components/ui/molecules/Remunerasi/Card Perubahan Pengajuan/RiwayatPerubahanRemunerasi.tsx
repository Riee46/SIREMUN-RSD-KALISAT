import React, { useEffect, useState } from 'react'
import CardProfileDokter from '../Verifikasi/CardProfileDokter'
import CardProfileDokterRiwayat from './Card Profile Dokter/CardProfileDokterRiwayat';
import { data } from 'react-router-dom';
import { remunerasiService } from '../../../../../services/RemunerasiService';
import Label from '../../../atoms/Label';
import Input from '../../../atoms/Input';
import Button from '../../../atoms/Button';

interface riwayatPerubahanProps{
    dataDokter: any;
    onCancel?: () => void;
}

const RiwayatPerubahanRemunerasi = ({dataDokter, onCancel}: riwayatPerubahanProps) => {
    const [detailData, setDetailData] = useState<any>(null)
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    const fetchDetail = async () => {
      if (!dataDokter?.id_pegawai) return;
      
      setIsLoading(true)
      try {
        const result = await remunerasiService.getRemunerasiById(dataDokter.id_pegawai)
        setDetailData(result)
      } catch (error) {
        console.error("Gagal mengambil detail remunerasi:", error)
      } finally {
        setIsLoading(false)
      }
    }

    fetchDetail()
  }, [dataDokter])

  if (isLoading) {
    return <div className='p-5 text-center text-gray-500'>Memuat data riwayat...</div>
  }

  const mergedData = {
    ...dataDokter,
    ...detailData?.pegawai,
    periode: detailData?.periode
  }

  return (
    <div className='font-jakarta'>
        <div className='bg-white pt-5 rounded-xl pb-7'>
            <div className='mx-5'>
                <CardProfileDokterRiwayat dataDokter={mergedData}/>
            </div>
            <div className='mx-5 mt-5'>
                <div className='flex gap-4'>
                    <div className='pb-7 bg-[#F0F3FF] w-full rounded-xl'>
                        <div className='mt-3 mx-3 flex justify-between'>
                            <Label namaLabel='TOTAL SEBELUM PERUBAHAN' classname='font-semibold text-[11px] text-[#6C7A77]'/>
                            <Label namaLabel='Awal (SIMRS)'/>
                        </div>
                    </div>
                    <div className='pb-20 bg-[#F0F3FF] w-full rounded-xl'>
                        <div className='mt-3 mx-3 flex justify-between'>
                            <Label namaLabel='TOTAL SETELAH PERUBAHAN (FINAL)' classname='text-[#006A62] text-[11px] font-semibold'/>
                        </div>
                    </div>
                </div>
            </div>
            <div className='mx-5 rounded-xl mt-5'>
                <Label namaLabel='Alasan / Catatan Penyesuaian' classname='font-semibold text-[12px] text-[#111C2D] mb-3'/>
                <div className='bg-[#F0F3FF] align-left pb-20'>
                    <Label namaLabel='nunggu backend'/>
                </div>
            </div>
            <div className='mx-5 mt-10 flex justify-between'>
                <Label namaLabel='Waktu Perubahan:' classname='text-[#6C7A77] text-[12px]'/>
                <Button namaBtn='Kembali ke Riwayat Perubahan' icon='akar-icons:arrow-left' bg='bg-[#16B5A8]' onClick={onCancel}/>
            </div>
        </div>
    </div>
  )
}

export default RiwayatPerubahanRemunerasi