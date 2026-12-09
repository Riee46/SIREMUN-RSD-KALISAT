import React, { useEffect, useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { remunerasiService } from '../../../../services/RemunerasiService';
import Navbar from '../../../ui/molecules/Navbar/Navbar';
import CardProfilDokter from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/CardProfilDokter';
import Label from '../../../ui/atoms/Label';
import RincianRemunerasi from '../../../ui/molecules/Remunerasi/Riwayat Remunerasi/RincianRemunerasi';
import Button from '../../../ui/atoms/Button';

const DetailRiwayat = ({ pegawai, onBack }: { pegawai?: any, onBack?: () => void }) => {
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  
  const rawIdPeriode = searchParams.get('id_periode');
  const rawIdPegawai = searchParams.get('id_pegawai');

  const parsedIdPeriode = rawIdPeriode && /^\d+$/.test(rawIdPeriode) ? Number(rawIdPeriode) : null;

  const [detailData, setDetailData] = useState<any>(null)
  const [isLoading, setIsLoading] = useState(false)
  const [errorMsg, setErrorMsg] = useState('')

  useEffect(() => {
    const fetchDetail = async () => {
      if (!parsedIdPeriode) {
        setErrorMsg("ID Periode tidak valid.");
        return;
      }
      if (!rawIdPegawai) {
        setErrorMsg("ID Pegawai tidak ditemukan di URL.");
        return;
      }
      
      setIsLoading(true)
      setErrorMsg('')

      try {
        const res = await remunerasiService.getRincianRiwayat(parsedIdPeriode, { id_pegawai: rawIdPegawai })
        
        if (res && (res.header || res.data_excel)) {
          setDetailData(res)
        } else if (res?.data && (res.data.header || res.data.data_excel)) {
          setDetailData(res.data)
        } else {
          setErrorMsg("Format data dari server tidak sesuai.");
        }
      } catch (error: any) {
        console.error("Gagal mengambil detail remunerasi:", error)
        setErrorMsg(error.response?.data?.message || "Terjadi kesalahan saat mengambil data.");
      } finally {
        setIsLoading(false)
      }
    }

    fetchDetail()
  }, [parsedIdPeriode, rawIdPegawai])

  const handleBack = () => {
    if (onBack) onBack();
    else navigate(-1);
  }

  return (
    <div className='mx-4 md:mx-7 font-jakarta'>
      <Navbar/>
      <div className='mt-4 md:mt-5'>
        <Label namaLabel='Rincian Remunerasi' classname='font-bold text-[20px] md:text-[24px] text-[#0F172A]'/>
        <Label namaLabel={`Riwayat remunerasi untuk periode ${detailData?.header?.periode || '...'}.`} classname='font-inter text-[13px] md:text-[14px] text-[#64748B]'/>
      </div>
      <div className='mt-5'>
        {isLoading ? (
          <div className='flex justify-center p-8 md:p-10'>
            <Label namaLabel='Memuat data remunerasi...' classname='text-[#64748B]'/>
          </div>
        ) : detailData ? (
          <div>
            <CardProfilDokter data={detailData}/>
            <RincianRemunerasi data={detailData}/>
            <div className='mt-5 mb-10'>
               <Button namaBtn='Kembali' icon='akar-icons:arrow-left' bg='bg-white' classname='border border-[#0F766E] w-full sm:w-auto justify-center' textColor='text-[#0F766E]' onClick={handleBack} />
            </div>
          </div>
        ) : (
          <div className='flex flex-col justify-center items-center p-8 md:p-10 gap-3 text-center'>
            <Label namaLabel={errorMsg || 'Data remunerasi tidak ditemukan.'} classname='text-red-500 text-center max-w-lg text-[13px] md:text-[14px]'/>
            <Button namaBtn='Kembali' bg='bg-white' classname='border border-red-500 w-full sm:w-auto justify-center' textColor='text-red-500' onClick={handleBack} />
          </div>
        )}
      </div>
    </div>
  )
}

export default DetailRiwayat